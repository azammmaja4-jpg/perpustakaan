<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $loanQuery = Loan::whereBetween('borrowed_at', [$from, $to->copy()->endOfDay()]);

        $stats = [
            'loans' => (clone $loanQuery)->count(),
            'active' => (clone $loanQuery)->where('status', Loan::STATUS_ACTIVE)->count(),
            'returned' => (clone $loanQuery)->where('status', Loan::STATUS_RETURNED)->count(),
            'lost' => (clone $loanQuery)->where('status', Loan::STATUS_LOST)->count(),
            'fines' => (float) Fine::whereBetween('created_at', [$from->startOfDay(), $to->copy()->endOfDay()])->sum('amount'),
            'unpaid_fines' => (float) Fine::unpaid()->whereBetween('created_at', [$from->startOfDay(), $to->copy()->endOfDay()])->sum('amount'),
        ];

        $byCategory = LoanItem::query()
            ->join('loans', 'loans.id', '=', 'loan_items.loan_id')
            ->join('books', 'books.id', '=', 'loan_items.book_id')
            ->join('categories', 'categories.id', '=', 'books.category_id')
            ->whereBetween('loans.borrowed_at', [$from, $to->copy()->endOfDay()])
            ->selectRaw('categories.name as category, COUNT(*) as total')
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get();

        $topBooks = LoanItem::query()
            ->selectRaw('book_id, title_snapshot, COUNT(*) as total')
            ->whereHas('loan', fn ($q) => $q->whereBetween('borrowed_at', [$from, $to->copy()->endOfDay()]))
            ->groupBy('book_id', 'title_snapshot')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        $monthly = $this->monthlyTrend();

        $loans = (clone $loanQuery)->with(['user', 'items.book'])->latest('borrowed_at')->paginate(15)->withQueryString();

        return view('reports.index', compact('stats', 'byCategory', 'topBooks', 'monthly', 'loans', 'from', 'to'));
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);

        $loans = Loan::with(['user', 'items.book', 'fines'])
            ->whereBetween('borrowed_at', [$from, $to->copy()->endOfDay()])
            ->latest('borrowed_at')
            ->get();

        $filename = 'laporan-peminjaman-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($loans) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Anggota', 'Username', 'Buku', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status', 'Hari Terlambat', 'Total Denda']);

            foreach ($loans as $loan) {
                fputcsv($out, [
                    $loan->code,
                    $loan->user?->name,
                    $loan->user?->username,
                    $loan->items->pluck('title_snapshot')->implode(' | '),
                    $loan->borrowed_at->format('Y-m-d'),
                    $loan->due_at->format('Y-m-d'),
                    $loan->returned_at?->format('Y-m-d') ?? '-',
                    $loan->statusLabel(),
                    $loan->lateDays(),
                    (float) $loan->fines->sum('amount'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : today()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->startOfDay() : today();

        return [$from, $to];
    }

    private function monthlyTrend(): array
    {
        $labels = [];
        $data = [];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        for ($i = 5; $i >= 0; $i--) {
            $month = today()->startOfMonth()->subMonths($i);
            $labels[] = $monthNames[$month->month - 1].' '.$month->format('y');
            $data[] = Loan::whereYear('borrowed_at', $month->year)->whereMonth('borrowed_at', $month->month)->count();
        }

        return ['labels' => $labels, 'data' => $data];
    }
}
