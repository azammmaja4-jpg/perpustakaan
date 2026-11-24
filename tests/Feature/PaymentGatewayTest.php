<?php

namespace Tests\Feature;

use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\User;
use App\Services\FineCalculationService;
use App\Services\LoanService;
use App\Services\Payments\PaymentGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_member_can_start_and_complete_a_sandbox_payment(): void
    {
        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $response = $this->actingAs($member)->post(route('fines.pay-online', $fine));

        $payment = FinePayment::firstOrFail();

        $response->assertRedirect(route('payments.checkout', $payment));
        $this->assertSame('gateway', $payment->method);
        $this->assertSame('sandbox', $payment->gateway);
        $this->assertNotNull($payment->reference);
        $this->assertSame(Fine::STATUS_PENDING, $fine->fresh()->status);

        $this->actingAs($member)
            ->get(route('payments.checkout', $payment))
            ->assertOk()
            ->assertSee('AzamPay Sandbox');

        $this->actingAs($member)
            ->post(route('payments.complete', $payment), ['result' => 'success'])
            ->assertRedirect(route('fines.show', $fine));

        $this->assertSame(FinePayment::STATUS_VERIFIED, $payment->fresh()->status);
        $this->assertSame(Fine::STATUS_PAID, $fine->fresh()->status);
        $this->assertNotNull($fine->fresh()->paid_at);
        $this->assertSame(1, $member->notifications()->count());
    }

    public function test_failed_sandbox_payment_returns_the_fine_to_unpaid(): void
    {
        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $this->actingAs($member)->post(route('fines.pay-online', $fine));
        $payment = FinePayment::firstOrFail();

        $this->actingAs($member)
            ->post(route('payments.complete', $payment), ['result' => 'failure'])
            ->assertRedirect(route('fines.show', $fine));

        $this->assertSame(FinePayment::STATUS_REJECTED, $payment->fresh()->status);
        $this->assertSame(Fine::STATUS_UNPAID, $fine->fresh()->status);
    }

    public function test_member_cannot_pay_or_complete_another_members_fine(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $fine = $this->makeFine($owner);

        $this->actingAs($owner)->post(route('fines.pay-online', $fine));
        $payment = FinePayment::firstOrFail();

        $this->actingAs($other)->post(route('fines.pay-online', $fine))->assertForbidden();
        $this->actingAs($other)->get(route('payments.checkout', $payment))->assertForbidden();
        $this->actingAs($other)->post(route('payments.complete', $payment), ['result' => 'success'])->assertForbidden();
    }

    public function test_webhook_rejects_a_bad_signature(): void
    {
        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $this->actingAs($member)->post(route('fines.pay-online', $fine));
        $payment = FinePayment::firstOrFail();

        $this->postJson(route('payments.webhook'), [
            'reference' => $payment->reference,
            'status' => 'settled',
            'signature' => 'not-a-valid-signature',
        ])->assertForbidden();

        $this->assertSame(Fine::STATUS_PENDING, $fine->fresh()->status);
    }

    public function test_webhook_with_a_valid_signature_settles_the_payment(): void
    {
        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $this->actingAs($member)->post(route('fines.pay-online', $fine));
        $payment = FinePayment::firstOrFail();

        $signature = app(PaymentGatewayService::class)->signature($payment->reference, 'settled');

        $this->postJson(route('payments.webhook'), [
            'reference' => $payment->reference,
            'status' => 'settled',
            'signature' => $signature,
        ])->assertOk()->assertJson(['ok' => true, 'processed' => true]);

        $this->assertSame(Fine::STATUS_PAID, $fine->fresh()->status);
        $this->assertSame(FinePayment::STATUS_VERIFIED, $payment->fresh()->status);
    }

    public function test_payment_cannot_be_settled_twice(): void
    {
        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $this->actingAs($member)->post(route('fines.pay-online', $fine));
        $payment = FinePayment::firstOrFail();

        $this->actingAs($member)->post(route('payments.complete', $payment), ['result' => 'success'])->assertRedirect();
        $this->actingAs($member)->post(route('payments.complete', $payment), ['result' => 'success'])->assertRedirect();

        $this->assertSame(1, FinePayment::where('status', FinePayment::STATUS_VERIFIED)->count());
        $this->assertSame(Fine::STATUS_PAID, $fine->fresh()->status);
    }

    public function test_manual_mode_hides_the_online_payment_flow(): void
    {
        config(['payments.driver' => 'manual']);

        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $this->actingAs($member)
            ->post(route('fines.pay-online', $fine))
            ->assertSessionHas('error');

        $this->assertSame(0, FinePayment::count());
    }

    private function makeFine(User $member): Fine
    {
        $loan = app(LoanService::class)->borrow($member, $this->createBook(), $this->admin);
        $loan->update(['borrowed_at' => today()->subDays(10), 'due_at' => today()->subDays(3)]);

        return app(FineCalculationService::class)->persistLateFine($loan, today());
    }
}
