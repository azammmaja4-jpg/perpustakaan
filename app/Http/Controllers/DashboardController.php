<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use App\Services\FineCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function __construct(private readonly FineCalculationService $fines) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return $user->isAdmin()
            ? $this->adminDashboard()
            : $this->memberDashboard($user);
    }

    private function adminDashboard()
    {
        $totalCopies = (int) Book::sum('stock');
        $availableCopies = (int) Book::sum('available_stock');
        $unpaidFineTotal = (float) Fine::unpaid()->sum('amount');
        $runningFineRows = $this->runningFineRows();

        $stats = [
            'total_books' => Book::count(),
            'total_copies' => $totalCopies,
            'total_categories' => Category::count(),
            'total_members' => User::where('role', '!=', User::ROLE_ADMIN)->count(),
            'available_books' => $availableCopies,
            'borrowed_books' => max(0, $totalCopies - $availableCopies),
            'overdue_loans' => Loan::overdue()->count(),
            'total_fines' => (float) Fine::sum('amount'),
            'unpaid_fines' => $unpaidFineTotal,
            'pending_payments' => \App\Models\FinePayment::where('status', 'pending')->count(),
        ];

        $fineRows = $this->fineRows($runningFineRows);

        $chart = $this->loanChart();

        $activities = ActivityLog::with('user')->latest()->take(8)->get();

        $popularBooks = \App\Models\LoanItem::query()
            ->selectRaw('book_id, COUNT(*) as total')
            ->with('book.category')
            ->groupBy('book_id')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        $recentMembers = User::where('role', '!=', User::ROLE_ADMIN)->latest()->take(5)->get();

        $recommendations = Book::available()->with('category')->inRandomOrder()->take(4)->get();

        return view('dashboard.admin', compact('stats', 'fineRows', 'chart', 'activities', 'popularBooks', 'recentMembers', 'recommendations'));
    }

    private function memberDashboard(User $user)
    {
        $activeLoans = $user->loans()
            ->active()
            ->with(['items.book'])
            ->orderBy('due_at')
            ->get();

        $runningFines = $this->fines->runningFinesFor($user)->keyBy(fn ($row) => $row['loan']->id);
        $runningTotal = (float) $runningFines->sum('amount');
        $unpaidTotal = (float) $user->fines()->unpaid()->sum('amount');

        $history = $user->loans()
            ->whereIn('status', [Loan::STATUS_RETURNED, Loan::STATUS_LOST])
            ->with(['items.book', 'fines'])
            ->latest('returned_at')
            ->take(5)
            ->get();

        $recommendations = Book::available()
            ->with('category')
            ->inRandomOrder()
            ->take(6)
            ->get();

        $activeReservations = BookReservation::where('user_id', $user->id)
            ->whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
            ->with('book.category')
            ->latest('reserved_at')
            ->get();

        $stats = [
            'active_loans' => $activeLoans->count(),
            'limit' => $user->borrowLimit(),
            'running_fines' => $runningTotal,
            'unpaid_fines' => $unpaidTotal,
            'total_fines' => $runningTotal + $unpaidTotal,
            'returned_total' => $user->loans()->where('status', Loan::STATUS_RETURNED)->count(),
        ];

        return view('dashboard.member', compact('user', 'activeLoans', 'runningFines', 'history', 'recommendations', 'activeReservations', 'stats'));
    }

    public function live(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return response()->json([
                'unpaid_fines' => (float) Fine::unpaid()->sum('amount'),
                'overdue_loans' => Loan::overdue()->count(),
                'generated_at' => now()->toIso8601String(),
            ]);
        }

        $running = $this->fines->runningFinesFor($user);

        return response()->json([
            'running_total' => (float) $running->sum('amount'),
            'unpaid_total' => (float) $user->fines()->unpaid()->sum('amount'),
            'loans' => $running->map(fn ($row) => [
                'loan_id' => $row['loan']->id,
                'days' => $row['days'],
                'amount' => $row['amount'],
                'waived' => $row['waived'],
            ])->values(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    private function runningFineRows(): Collection
    {
        return Loan::overdue()
            ->with(['user', 'items.book'])
            ->get()
            ->flatMap(function (Loan $loan) {
                if (! $loan->user || $loan->user->isVvip() || $loan->user->isAdmin()) {
                    return [];
                }

                $calculation = $this->fines->calculateLateFine($loan);

                return $loan->items->map(fn ($item) => [
                    'name' => $loan->user->name,
                    'username' => $loan->user->username,
                    'role' => $loan->user->role,
                    'book' => $item->title_snapshot,
                    'due_at' => $loan->due_at,
                    'days' => $calculation['days'],
                    'amount' => (float) $calculation['amount'],
                    'status' => Fine::STATUS_UNPAID,
                ]);
            });
    }

    private function fineRows(Collection $runningRows): Collection
    {
        $persisted = Fine::unpaid()
            ->with(['user', 'loan', 'loanItem'])
            ->get()
            ->map(fn (Fine $fine) => [
                'name' => $fine->user?->name ?? '-',
                'username' => $fine->user?->username ?? '-',
                'role' => $fine->user?->role ?? User::ROLE_USER,
                'book' => $fine->loanItem?->title_snapshot ?? '-',
                'due_at' => $fine->loan?->due_at,
                'days' => $fine->days_late,
                'amount' => (float) $fine->amount,
                'status' => $fine->status,
            ]);

        return $runningRows
            ->concat($persisted)
            ->sortByDesc(fn ($row) => $row['due_at'])
            ->values();
    }

    private function loanChart(): array
    {
        $start = today()->subDays(6);
        $counts = Loan::query()
            ->selectRaw('DATE(borrowed_at) as day, COUNT(*) as total')
            ->whereDate('borrowed_at', '>=', $start)
            ->groupBy('day')
            ->pluck('total', 'day');

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $labels = [];
        $data = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $labels[] = $dayNames[$date->dayOfWeek].' '.$date->format('d/m');
            $data[] = (int) ($counts[$date->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }
}
