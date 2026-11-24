<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanRequest;
use App\Models\Book;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\LoanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $query = $user->isAdmin()
            ? Loan::with(['user', 'items.book', 'fines'])
            : $user->loans()->with(['items.book', 'fines']);

        $query->when($request->filled('status'), function ($q) use ($request) {
            $status = $request->status;

            return match ($status) {
                'overdue' => $q->overdue(),
                'active' => $q->where('status', Loan::STATUS_ACTIVE),
                'returned' => $q->where('status', Loan::STATUS_RETURNED),
                'lost' => $q->where('status', Loan::STATUS_LOST),
                default => $q,
            };
        });

        if ($user->isAdmin() && $request->filled('q')) {
            $term = $request->q;
            $query->where(function ($q) use ($term) {
                $q->where('code', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('username', 'like', "%{$term}%"))
                    ->orWhereHas('items', fn ($i) => $i->where('title_snapshot', 'like', "%{$term}%"));
            });
        }

        $loans = $query->latest('borrowed_at')->latest('id')->paginate(10)->withQueryString();

        return view('loans.index', compact('loans'));
    }

    public function create()
    {
        Gate::authorize('manage', Loan::class);

        $members = User::where('role', '!=', User::ROLE_ADMIN)->where('status', 'active')->orderBy('name')->get();
        $books = Book::available()->with('category')->orderBy('title')->get();

        return view('loans.create', [
            'mode' => 'admin',
            'action' => route('admin.loans.store'),
            'members' => $members,
            'books' => $books,
            'limit' => null,
            'activeCount' => 0,
        ]);
    }

    public function createOwn(Request $request)
    {
        Gate::authorize('create', Loan::class);

        $user = $request->user();

        $activeCount = $this->activeItemCount($user);
        $books = Book::available()
            ->with('category')
            ->whereDoesntHave('loanItems', fn ($q) => $q
                ->where('status', LoanItem::STATUS_ACTIVE)
                ->whereHas('loan', fn ($loan) => $loan->where('user_id', $user->id)->where('status', Loan::STATUS_ACTIVE)))
            ->orderBy('title')
            ->get();

        return view('loans.create', [
            'mode' => 'member',
            'action' => route('loans.store'),
            'members' => collect(),
            'books' => $books,
            'limit' => $user->borrowLimit(),
            'activeCount' => $activeCount,
        ]);
    }

    public function store(LoanRequest $request)
    {
        Gate::authorize('create', Loan::class);

        $books = Book::whereIn('id', $request->validated('book_ids'))->get();
        $loan = $this->loans->borrow($request->user(), $books->all(), $request->user());

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Peminjaman '.$loan->items()->count().' buku berhasil dibuat. Jatuh tempo '.$loan->due_at->format('d M Y').'.');
    }

    public function adminStore(Request $request)
    {
        Gate::authorize('manage', Loan::class);

        $bookIds = $request->input('book_ids');

        if (is_string($bookIds)) {
            $bookIds = [$bookIds];
        }

        if ((! is_array($bookIds) || $bookIds === []) && $request->filled('book_id')) {
            $bookIds = [$request->input('book_id')];
        }

        $request->merge(['book_ids' => is_array($bookIds) ? array_values(array_filter($bookIds, fn ($id) => $id !== null && $id !== '')) : []]);

        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('status', 'active')->whereNot('role', User::ROLE_ADMIN)],
            'book_ids' => ['required', 'array', 'min:1', 'max:10'],
            'book_ids.*' => ['integer', 'distinct', Rule::exists('books', 'id')->whereNull('deleted_at')],
        ], [
            'user_id.required' => 'Pilih anggota.',
            'book_ids.required' => 'Pilih minimal satu buku.',
            'book_ids.min' => 'Pilih minimal satu buku.',
            'book_ids.*.distinct' => 'Buku yang sama tidak boleh dipilih dua kali.',
            'book_ids.*.exists' => 'Buku tidak ditemukan.',
        ]);

        $member = User::findOrFail($validated['user_id']);
        $books = Book::whereIn('id', $validated['book_ids'])->get();
        $loan = $this->loans->borrow($member, $books->all(), $request->user());

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', 'Peminjaman '.$loan->items()->count().' buku untuk '.$member->name.' berhasil dibuat.');
    }

    private function activeItemCount(User $user): int
    {
        return LoanItem::where('status', LoanItem::STATUS_ACTIVE)
            ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id)->where('status', Loan::STATUS_ACTIVE))
            ->count();
    }

    public function show(Request $request, Loan $loan)
    {
        Gate::authorize('view', $loan);

        $loan->load(['user', 'items.book.category', 'fines.payments', 'processor']);

        return view('loans.show', compact('loan'));
    }

    public function returnLoan(Request $request, Loan $loan)
    {
        Gate::authorize('manage', Loan::class);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->loans->returnLoan($loan, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', 'Buku berhasil dikembalikan.');
    }

    public function markLost(Request $request, Loan $loan)
    {
        Gate::authorize('manage', Loan::class);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->loans->markLost($loan, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', 'Transaksi ditandai hilang dan denda ganti rugi telah dibuat.');
    }
}
