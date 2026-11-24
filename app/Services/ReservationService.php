<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Notifications\ReservationFulfilledNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Create a reservation for a book.
     */
    public function reserve(User $user, Book $book): BookReservation
    {
        return DB::transaction(function () use ($user, $book) {
            if (! $user->isActive()) {
                throw ValidationException::withMessages(['book' => 'Akun Anda tidak aktif.']);
            }

            // Cannot reserve a book that is available for immediate borrowing.
            $heldByOther = BookReservation::where('book_id', $book->id)
                ->where('status', BookReservation::STATUS_FULFILLED)
                ->where('user_id', '!=', $user->id)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', today());
                })
                ->exists();

            if ($book->available_stock > 0 && ! $heldByOther) {
                throw ValidationException::withMessages([
                    'book' => 'Buku ini sedang tersedia untuk dipinjam langsung.',
                ]);
            }

            // Cannot reserve if the user already has an active/held reservation for this book.
            $existing = BookReservation::where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'book' => $existing->isFulfilled()
                        ? 'Buku ini sudah siap diambil untuk Anda. Silakan pinjam dari katalog.'
                        : 'Anda sudah memiliki reservasi aktif untuk buku ini.',
                ]);
            }

            // Check borrow limit: active reservations count toward quota.
            $activeCount = BookReservation::where('user_id', $user->id)
                ->whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
                ->count();

            $activeLoans = LoanItem::where('status', LoanItem::STATUS_ACTIVE)
                ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id)->where('status', Loan::STATUS_ACTIVE))
                ->count();

            if ($activeCount + $activeLoans >= $user->borrowLimit()) {
                throw ValidationException::withMessages([
                    'book' => 'Kuota pinjaman atau reservasi aktif Anda telah tercapai.',
                ]);
            }

            $reservation = BookReservation::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'reserved_at' => today(),
                'expires_at' => today()->addDays(7),
                'status' => BookReservation::STATUS_ACTIVE,
            ]);

            $this->logger->log(
                'book.reservation_created',
                "Reservasi buku \"{$book->title}\" dibuat untuk {$user->username}.",
                $reservation,
            );

            return $reservation;
        });
    }

    /**
     * Cancel an active reservation.
     */
    public function cancel(BookReservation $reservation, ?User $actor = null): BookReservation
    {
        if (! in_array($reservation->status, [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED], true)) {
            throw ValidationException::withMessages([
                'reservation' => 'Reservasi ini sudah tidak aktif.',
            ]);
        }

        $reservation->update([
            'status' => BookReservation::STATUS_CANCELLED,
        ]);

        $this->logger->log(
            'book.reservation_cancelled',
            "Reservasi buku \"{$reservation->book->title}\" dibatalkan.",
            $reservation,
        );

        return $reservation->fresh();
    }

    /**
     * Fulfill a reservation when a book copy becomes available.
     * Called after a book is returned.
     */
    public function fulfillNext(Book $book): ?BookReservation
    {
        $reservation = BookReservation::where('book_id', $book->id)
            ->where('status', BookReservation::STATUS_ACTIVE)
            ->where('expires_at', '>=', today())
            ->orderBy('reserved_at')
            ->first();

        if (! $reservation) {
            return null;
        }

        $reservation->update([
            'status' => BookReservation::STATUS_FULFILLED,
            'fulfilled_at' => now(),
        ]);

        $reservation->loadMissing('user', 'book');

        $this->logger->log(
            'book.reservation_fulfilled',
            "Reservasi buku \"{$book->title}\" untuk {$reservation->user->username} telah terpenuhi.",
            $reservation,
        );

        $reservation->user?->notify(new ReservationFulfilledNotification($reservation));

        return $reservation->fresh();
    }

    /**
     * Expire reservations that have passed their expiry date.
     */
    public function expireStale(): int
    {
        $expired = BookReservation::whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
            ->where('expires_at', '<', today())
            ->update(['status' => BookReservation::STATUS_EXPIRED]);

        return $expired;
    }

    /**
     * Get active reservations for a user.
     */
    public function activeFor(User $user)
    {
        return BookReservation::where('user_id', $user->id)
            ->whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
            ->with('book.category')
            ->orderBy('reserved_at')
            ->get();
    }

    /**
     * Get all active reservations for a book (admin view).
     */
    public function activeForBook(Book $book)
    {
        return BookReservation::where('book_id', $book->id)
            ->where('status', BookReservation::STATUS_ACTIVE)
            ->with('user')
            ->orderBy('reserved_at')
            ->get();
    }
}
