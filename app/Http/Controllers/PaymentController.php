<?php

namespace App\Http\Controllers;

use App\Models\FinePayment;
use App\Services\FinePaymentService;
use App\Services\Payments\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGatewayService $gateway) {}

    public function checkout(FinePayment $payment)
    {
        Gate::authorize('view', $payment->fine);
        $this->ensureOwner($payment);

        if (! $this->gateway->enabled() || ! $payment->reference) {
            return redirect()->route('fines.show', $payment->fine)
                ->with('error', 'Pembayaran online belum tersedia. Gunakan unggah bukti transfer.');
        }

        if ($payment->status !== FinePayment::STATUS_PENDING) {
            return redirect()->route('fines.show', $payment->fine)
                ->with('info', 'Pembayaran ini sudah diproses.');
        }

        $payment->load('fine');

        return view('payments.sandbox', compact('payment'));
    }

    public function complete(Request $request, FinePayment $payment, FinePaymentService $settler)
    {
        Gate::authorize('view', $payment->fine);
        $this->ensureOwner($payment);

        $validated = $request->validate([
            'result' => ['required', 'in:success,failure'],
        ]);

        if ($payment->status !== FinePayment::STATUS_PENDING) {
            return redirect()->route('fines.show', $payment->fine)
                ->with('info', 'Pembayaran ini sudah diproses.');
        }

        $approved = $validated['result'] === 'success';

        $settled = $settler->settle(
            $payment,
            $approved,
            null,
            $approved ? 'Pembayaran otomatis melalui '.$this->gateway->label().'.' : 'Pembayaran gagal pada '.$this->gateway->label().'.',
        );

        if (! $settled) {
            return redirect()->route('fines.show', $payment->fine)
                ->with('info', 'Pembayaran ini sudah diproses.');
        }

        return redirect()->route('fines.show', $payment->fine)
            ->with($approved ? 'success' : 'error', $approved
                ? 'Pembayaran berhasil. Denda telah lunas.'
                : 'Pembayaran gagal. Denda kembali berstatus belum dibayar.');
    }

    /**
     * Provider callback endpoint. Authenticated by HMAC signature, not a session.
     */
    public function webhook(Request $request, FinePaymentService $settler)
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:64'],
            'status' => ['required', 'string', 'in:settled,failed'],
            'signature' => ['required', 'string'],
        ]);

        if (! $this->gateway->verifySignature($validated['reference'], $validated['status'], $validated['signature'])) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $payment = FinePayment::where('reference', $validated['reference'])->first();

        if (! $payment) {
            return response()->json(['message' => 'Reference not found.'], 404);
        }

        $approved = $this->gateway->isSuccessfulStatus($validated['status']);

        $settled = $settler->settle($payment, $approved, null, $approved
            ? 'Dikonfirmasi otomatis oleh '.$this->gateway->label().'.'
            : 'Ditolak otomatis oleh '.$this->gateway->label().'.');

        return response()->json([
            'ok' => true,
            'processed' => $settled !== null,
        ]);
    }

    private function ensureOwner(FinePayment $payment): void
    {
        abort_unless($payment->user_id === auth()->id(), 403);
    }
}
