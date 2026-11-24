<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinePaymentRequest;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Services\ActivityLogger;
use App\Services\FineCalculationService;
use App\Services\FinePaymentService;
use App\Services\Payments\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FineController extends Controller
{
    public function __construct(private readonly FineCalculationService $calculator) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $fines = Fine::with(['user', 'loan', 'loanItem', 'payments'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
                ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
                ->when($request->filled('q'), function ($q) use ($request) {
                    $term = $request->q;
                    $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('username', 'like', "%{$term}%"));
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();

            $pendingPayments = FinePayment::with(['fine.user', 'user'])
                ->where('status', FinePayment::STATUS_PENDING)
                ->latest()
                ->take(10)
                ->get();

            $summary = [
                'total' => (float) Fine::sum('amount'),
                'unpaid' => (float) Fine::where('status', Fine::STATUS_UNPAID)->sum('amount'),
                'pending' => (float) Fine::where('status', Fine::STATUS_PENDING)->sum('amount'),
                'paid' => (float) Fine::where('status', Fine::STATUS_PAID)->sum('amount'),
            ];

            return view('fines.index', compact('fines', 'pendingPayments', 'summary'));
        }

        $running = $this->calculator->runningFinesFor($user);
        $fines = $user->fines()
            ->with(['loan', 'loanItem', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(8)
            ->withQueryString();

        return view('fines.index', [
            'fines' => $fines,
            'running' => $running,
            'runningTotal' => (float) $running->sum('amount'),
            'unpaidTotal' => (float) $user->fines()->unpaid()->sum('amount'),
        ]);
    }

    public function show(Fine $fine)
    {
        Gate::authorize('view', $fine);

        $fine->load(['user', 'loan.items.book', 'loanItem.book', 'payments.verifier', 'verifier']);

        return view('fines.show', compact('fine'));
    }

    public function pay(FinePaymentRequest $request, Fine $fine, ActivityLogger $logger)
    {
        Gate::authorize('pay', $fine);

        $proofPath = $request->file('proof')?->store('fine-proofs', 'public');

        DB::transaction(function () use ($request, $fine, $proofPath) {
            $fine->payments()->create([
                'user_id' => $request->user()->id,
                'amount' => $fine->amount,
                'method' => $request->method,
                'proof_path' => $proofPath,
                'status' => FinePayment::STATUS_PENDING,
                'notes' => $request->notes,
            ]);

            $fine->update(['status' => Fine::STATUS_PENDING]);
        });

        $logger->log('fine.payment_submitted', "Pembayaran denda #{$fine->id} diajukan.", $fine);

        return back()->with('success', 'Pembayaran berhasil diajukan dan menunggu verifikasi admin.');
    }

    public function verify(Request $request, FinePayment $payment, FinePaymentService $settler)
    {
        Gate::authorize('verify', Fine::class);

        $validated = $request->validate([
            'action' => ['required', 'in:verified,rejected'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $settled = $settler->settle(
            $payment,
            $validated['action'] === 'verified',
            $request->user(),
            $validated['notes'] ?? null,
        );

        if (! $settled) {
            return back()->with('info', 'Pembayaran ini sudah diproses sebelumnya.');
        }

        return back()->with('success', 'Verifikasi pembayaran berhasil diproses.');
    }

    public function payOnline(Request $request, Fine $fine, PaymentGatewayService $gateway)
    {
        Gate::authorize('pay', $fine);

        if (! $gateway->enabled()) {
            return back()->with('error', 'Pembayaran online sedang dinonaktifkan. Silakan unggah bukti transfer.');
        }

        if ($fine->payments()->where('status', FinePayment::STATUS_PENDING)->exists()) {
            return back()->with('info', 'Sudah ada pembayaran yang menunggu verifikasi untuk denda ini.');
        }

        $payment = DB::transaction(function () use ($fine, $request, $gateway) {
            $payment = $fine->payments()->create([
                'user_id' => $request->user()->id,
                'amount' => $fine->amount,
                'method' => 'gateway',
                'status' => FinePayment::STATUS_PENDING,
                'notes' => 'Pembayaran online melalui '.$gateway->label().'.',
            ]);

            $fine->update(['status' => Fine::STATUS_PENDING]);

            return $gateway->createCheckout($payment);
        });

        return redirect()->route('payments.checkout', $payment)
            ->with('success', 'Silakan selesaikan pembayaran pada halaman gateway.');
    }
}
