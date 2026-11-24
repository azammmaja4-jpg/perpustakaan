<?php

namespace Tests\Feature;

use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class FineTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    private function createLateFine(User $member, User $admin, float $price = 100000): Fine
    {
        $book = $this->createBook(['price' => $price]);
        $loan = app(LoanService::class)->borrow($member, $book, $admin);
        $loan->update([
            'borrowed_at' => today()->subDays(12),
            'due_at' => today()->subDays(5),
        ]);

        app(LoanService::class)->returnLoan($loan, $admin);

        return Fine::where('loan_id', $loan->id)->firstOrFail();
    }

    public function test_member_can_submit_transfer_payment_proof(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $this->actingAs($member)
            ->post(route('fines.pay', $fine), [
                'method' => 'transfer',
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
                'notes' => 'Transfer BCA.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment = FinePayment::firstOrFail();

        $this->assertSame($fine->id, $payment->fine_id);
        $this->assertSame($member->id, $payment->user_id);
        $this->assertSame(FinePayment::STATUS_PENDING, $payment->status);
        $this->assertSame(Fine::STATUS_PENDING, $fine->fresh()->status);
        Storage::disk('public')->assertExists($payment->proof_path);
    }

    public function test_transfer_payment_requires_proof(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $this->actingAs($member)
            ->post(route('fines.pay', $fine), ['method' => 'transfer'])
            ->assertSessionHasErrors('proof');

        $this->assertSame(0, FinePayment::count());
    }

    public function test_cash_payment_can_be_submitted_without_proof(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $this->actingAs($member)
            ->post(route('fines.pay', $fine), [
                'method' => 'cash',
                'notes' => 'Dibayar di meja sirkulasi.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('fine_payments', [
            'fine_id' => $fine->id,
            'method' => 'cash',
            'status' => FinePayment::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_verify_payment_and_mark_fine_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $payment = FinePayment::create([
            'fine_id' => $fine->id,
            'user_id' => $member->id,
            'amount' => $fine->amount,
            'method' => 'cash',
            'status' => FinePayment::STATUS_PENDING,
        ]);
        $fine->update(['status' => Fine::STATUS_PENDING]);

        $this->actingAs($admin)
            ->post(route('admin.payments.verify', $payment), [
                'action' => 'verified',
                'notes' => 'Diterima petugas.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(FinePayment::STATUS_VERIFIED, $payment->fresh()->status);
        $this->assertSame($admin->id, $payment->fresh()->verified_by);
        $this->assertSame(Fine::STATUS_PAID, $fine->fresh()->status);
        $this->assertNotNull($fine->fresh()->paid_at);
    }

    public function test_admin_can_reject_payment_and_fine_returns_to_unpaid(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $payment = FinePayment::create([
            'fine_id' => $fine->id,
            'user_id' => $member->id,
            'amount' => $fine->amount,
            'method' => 'transfer',
            'status' => FinePayment::STATUS_PENDING,
        ]);
        $fine->update(['status' => Fine::STATUS_PENDING]);

        $this->actingAs($admin)
            ->post(route('admin.payments.verify', $payment), [
                'action' => 'rejected',
                'notes' => 'Bukti tidak terbaca.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(FinePayment::STATUS_REJECTED, $payment->fresh()->status);
        $this->assertSame(Fine::STATUS_UNPAID, $fine->fresh()->status);
    }

    public function test_member_cannot_pay_or_view_another_members_fine(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $fine = $this->createLateFine($owner, $admin);

        $this->actingAs($other)->get(route('fines.show', $fine))->assertForbidden();
        $this->actingAs($other)
            ->post(route('fines.pay', $fine), ['method' => 'cash'])
            ->assertForbidden();

        $this->actingAs($owner)->get(route('fines.show', $fine))->assertOk();
    }

    public function test_member_cannot_pay_a_fine_twice_while_pending(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $this->actingAs($member)
            ->post(route('fines.pay', $fine), ['method' => 'cash'])
            ->assertSessionHasNoErrors();

        $this->actingAs($member)
            ->post(route('fines.pay', $fine), ['method' => 'cash'])
            ->assertForbidden();

        $this->assertSame(1, FinePayment::count());
    }

    public function test_non_admin_cannot_verify_payments(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->createLateFine($member, $admin);

        $payment = FinePayment::create([
            'fine_id' => $fine->id,
            'user_id' => $member->id,
            'amount' => $fine->amount,
            'method' => 'cash',
            'status' => FinePayment::STATUS_PENDING,
        ]);

        $this->actingAs($member)
            ->post(route('admin.payments.verify', $payment), ['action' => 'verified'])
            ->assertForbidden();
    }
}
