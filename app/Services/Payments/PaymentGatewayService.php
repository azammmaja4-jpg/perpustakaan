<?php

namespace App\Services\Payments;

use App\Models\FinePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentGatewayService
{
    public function driver(): string
    {
        return (string) config('payments.driver', 'sandbox');
    }

    public function enabled(): bool
    {
        return $this->driver() !== 'manual';
    }

    public function label(): string
    {
        return (string) config('payments.sandbox.label', 'AzamPay Sandbox');
    }

    /**
     * Create a gateway reference for a pending payment.
     */
    public function createCheckout(FinePayment $payment): FinePayment
    {
        $reference = 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));

        $payment->update([
            'gateway' => $this->driver(),
            'reference' => $reference,
            'payload' => [
                'amount' => (float) $payment->amount,
                'currency' => config('payments.currency', 'IDR'),
                'created_at' => now()->toIso8601String(),
            ],
        ]);

        return $payment->fresh();
    }

    public function checkoutUrl(FinePayment $payment): string
    {
        return route('payments.checkout', $payment);
    }

    public function signature(string $reference, string $status): string
    {
        return hash_hmac('sha256', $reference.'|'.$status, (string) config('payments.sandbox.secret'));
    }

    public function verifySignature(string $reference, string $status, ?string $signature): bool
    {
        return is_string($signature)
            && $signature !== ''
            && hash_equals($this->signature($reference, $status), $signature);
    }

    /**
     * Reference statuses accepted from a provider callback.
     */
    public function isSuccessfulStatus(string $status): bool
    {
        return in_array($status, ['settled', 'paid', 'success'], true);
    }

    /**
     * Whether the given payment was created through the gateway.
     */
    public function isGatewayPayment(FinePayment $payment): bool
    {
        return $payment->gateway !== null;
    }

    /**
     * Record the provider payload without exposing card data.
     */
    public function recordPayload(FinePayment $payment, array $payload): void
    {
        DB::table('fine_payments')
            ->where('id', $payment->id)
            ->update(['payload' => json_encode(array_merge($payment->payload ?? [], $payload))]);
    }
}
