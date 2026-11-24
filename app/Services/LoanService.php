<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function __construct(
        private readonly FineCalculationService $fines,
        private readonly ActivityLogger $logger,
        private readonly ReservationService $reservations,
    ) {}

    /**
     * Create a single loan transaction containing one or more books.
     *
     * @param  Book|array<int, Book>  $books
     */
    public function borrow(User $user, Book|array $books, ?User $actor = null): Loan
    {
        $collection = collect(is_array($books) ? $books : [$books])
            ->filter(fn ($book) => $book instanceof Book)
            ->unique('id');

        if ($collection->isEmpty()) {
            throw ValidationException::withMessages(['book' => 'Pilih minimal satu buku untuk dipinjam.']);
        }

        return DB::transaction(function () use ($user, $collection, $actor) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUser->isActive()) {
                throw ValidationException::withMessages(['book' => 'Akun Anda tidak aktif. Hubungi administrator.']);
            }

            $ids = $collection->pluck('id')->sort()->values();

            /** @var Collection<int, Book> $lockedBooks */
            $lockedBooks = Book::whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($lockedBooks->count() !== $ids->count()) {
                throw ValidationException::withMessages(['book' => 'Salah satu buku tidak ditemukan. Muat ulang halaman lalu coba lagi.']);
            }

            foreach ($lockedBooks as $book) {
                if ($book->status !== Book::STATUS_ACTIVE) {
                    throw ValidationException::withMessages([
                        'book' => "Buku \"{$book->title}\" sedang tidak dapat dipinjam.",
                    ]);
                }

                if ($book->available_stock < 1) {
                    throw ValidationException::withMessages([
                        'book' => "Stok buku \"{$book->title}\" habis. Silakan pilih buku lain.",
                    ]);
                }
            }

            $activeCount = LoanItem::where('status', LoanItem::STATUS_ACTIVE)
                ->whereHas('loan', fn ($q) => $q->where('user_id', $lockedUser->id)->where('status', Loan::STATUS_ACTIVE))
                ->count();

            $requested = $lockedBooks->count();

            if ($activeCount + $requested > $lockedUser->borrowLimit()) {
                $remaining = max(0, $lockedUser->borrowLimit() - $activeCount);

                throw ValidationException::withMessages([
                    'book' => "Batas peminjaman aktif {$lockedUser->roleLabel()} adalah {$lockedUser->borrowLimit()} buku. Sisa kuota Anda {$remaining} buku, sedangkan Anda memilih {$requested} buku.",
                ]);
            }

            $alreadyBorrowed = LoanItem::whereIn('book_id', $ids)
                ->where('status', LoanItem::STATUS_ACTIVE)
                ->whereHas('loan', fn ($q) => $q->where('user_id', $lockedUser->id)->where('status', Loan::STATUS_ACTIVE))
                ->with('book')
                ->get();

            if ($alreadyBorrowed->isNotEmpty()) {
                $titles = $alreadyBorrowed->map(fn ($item) => $item->book?->title ?? $item->title_snapshot)->implode(', ');

                throw ValidationException::withMessages([
                    'book' => "Anda masih meminjam: {$titles}. Kembalikan terlebih dahulu sebelum meminjam ulang.",
                ]);
            }

            $heldForOthers = BookReservation::whereIn('book_id', $ids)
                ->where('status', BookReservation::STATUS_FULFILLED)
                ->where('user_id', '!=', $lockedUser->id)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', today());
                })
                ->with('book')
                ->get();

            if ($heldForOthers->isNotEmpty()) {
                $titles = $heldForOthers->map(fn ($r) => $r->book?->title ?? 'Buku')->unique()->implode(', ');

                throw ValidationException::withMessages([
                    'book' => "Buku sedang dipegang untuk pemilik reservasi: {$titles}.",
                ]);
            }

            $loan = Loan::create([
                'code' => $this->generateCode(),
                'user_id' => $lockedUser->id,
                'borrowed_at' => today(),
                'due_at' => today()->addDays(7),
                'status' => Loan::STATUS_ACTIVE,
                'processed_by' => $actor?->id,
            ]);

            foreach ($lockedBooks as $book) {
                LoanItem::create([
                    'loan_id' => $loan->id,
                    'book_id' => $book->id,
                    'title_snapshot' => $book->title,
                    'price_snapshot' => $book->price,
                    'status' => LoanItem::STATUS_ACTIVE,
                ]);

                $book->decrement('available_stock');
            }

            BookReservation::where('user_id', $lockedUser->id)
                ->whereIn('book_id', $ids)
                ->where('status', BookReservation::STATUS_FULFILLED)
                ->update(['status' => BookReservation::STATUS_CLAIMED]);

            $this->logger->fromLoan(
                $loan,
                'loan.created',
                "Peminjaman {$loan->code} ({$requested} buku) dibuat untuk {$lockedUser->username}.",
            );

            return $loan;
        });
    }

    public function returnLoan(Loan $loan, ?User $actor = null, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($loan, $actor, $notes) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($loan->status !== Loan::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['loan' => 'Transaksi ini sudah tidak aktif.']);
            }

            $loan->load('items');

            foreach ($loan->items as $item) {
                if ($item->status !== LoanItem::STATUS_ACTIVE) {
                    continue;
                }

                $book = Book::whereKey($item->book_id)->lockForUpdate()->first();

                if ($book) {
                    $book->available_stock = min($book->stock, $book->available_stock + 1);
                    $book->save();

                    // Fulfill the next reservation when a copy becomes available.
                    if ($book->available_stock >= 1) {
                        $this->reservations->fulfillNext($book);
                    }
                }

                $item->update([
                    'status' => LoanItem::STATUS_RETURNED,
                    'returned_at' => today(),
                ]);
            }

            $loan->update([
                'returned_at' => today(),
                'status' => Loan::STATUS_RETURNED,
                'processed_by' => $actor?->id,
                'notes' => $notes ?: $loan->notes,
            ]);

            $this->fines->persistLateFine($loan, today());

            $this->logger->fromLoan($loan, 'loan.returned', "Buku untuk transaksi {$loan->code} dikembalikan.");

            return $loan->fresh();
        });
    }

    public function markLost(Loan $loan, ?User $actor = null, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($loan, $actor, $notes) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($loan->status !== Loan::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['loan' => 'Transaksi ini sudah tidak aktif.']);
            }

            $loan->load('items');

            foreach ($loan->items as $item) {
                if ($item->status !== LoanItem::STATUS_ACTIVE) {
                    continue;
                }

                $book = Book::whereKey($item->book_id)->lockForUpdate()->first();

                if ($book) {
                    // The borrowed copy is removed from the collection; available stock is untouched.
                    $book->stock = max(0, $book->stock - 1);
                    $book->available_stock = min($book->available_stock, $book->stock);
                    $book->save();
                }

                $item->update([
                    'status' => LoanItem::STATUS_LOST,
                    'returned_at' => today(),
                ]);

                $this->fines->persistLostFine($loan, $item->id);
            }

            $loan->update([
                'returned_at' => today(),
                'status' => Loan::STATUS_LOST,
                'processed_by' => $actor?->id,
                'notes' => $notes ?: $loan->notes,
            ]);

            $this->logger->fromLoan($loan, 'loan.lost', "Buku pada transaksi {$loan->code} dilaporkan hilang.");

            return $loan->fresh();
        });
    }

    private function generateCode(): string
    {
        do {
            $code = 'PJM-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Loan::where('code', $code)->exists());

        return $code;
    }
}
