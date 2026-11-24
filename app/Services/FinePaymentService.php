<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\User;
use App\Notifications\FinePaymentReviewedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class FinePaymentService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Approve or reject a pending payment exactly once.
     *
     * @return FinePayment|null Null when the payment was already processed.
     */
    public function settle(FinePayment $payment, bool $approved, ?User $verifier = null, ?string $notes = null): ?FinePayment
    {
        $settled = DB::transaction(function () use ($payment, $approved, $verifier, $notes) {
            $payment = FinePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== FinePayment::STATUS_PENDING) {
                return null;
            }

            $fine = Fine::whereKey($payment->fine_id)->lockForUpdate()->firstOrFail();

            if ($approved) {
                $payment->update([
                    'status' => FinePayment::STATUS_VERIFIED,
                    'verified_by' => $verifier?->id,
                    'verified_at' => now(),
                    'notes' => $notes ?? $payment->notes,
                ]);

                $fine->update([
                    'status' => Fine::STATUS_PAID,
                    'paid_at' => now(),
                    'verified_by' => $verifier?->id,
                ]);
            } else {
                $payment->update([
                    'status' => FinePayment::STATUS_REJECTED,
                    'verified_by' => $verifier?->id,
                    'verified_at' => now(),
                    'notes' => $notes ?? $payment->notes,
                ]);

                $fine->update(['status' => Fine::STATUS_UNPAID]);
            }

            return $payment->fresh();
        });

        if (! $settled) {
            return null;
        }

        $this->logger->log(
            $approved ? 'fine.payment_verified' : 'fine.payment_rejected',
            "Pembayaran denda #{$settled->fine_id} ".($approved ? 'diverifikasi' : 'ditolak').($verifier ? " oleh {$verifier->username}" : ' via gateway').'.',
            $settled,
        );

        try {
            $settled->user?->notify(new FinePaymentReviewedNotification($settled));
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim notifikasi pembayaran denda.', [
                'payment' => $settled->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return $settled;
    }
}
