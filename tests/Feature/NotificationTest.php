<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use App\Jobs\SendLoanNotifications;
use App\Notifications\LoanDueSoonNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    public function test_notify_due_command_dispatches_queue_job(): void
    {
        Bus::fake();

        $this->artisan('loans:notify-due --queue');

        Bus::assertDispatched(SendLoanNotifications::class);
    }

    public function test_send_loan_notifications_job_sends_due_soon_reminder(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook();

        $loan = app(\App\Services\LoanService::class)->borrow($member, $book, $admin);
        $loan->update(['due_at' => today()->addDay()]);

        SendLoanNotifications::dispatch(2)->handle();

        $this->assertDatabaseCount('notifications', 1);
        $this->assertNotNull($loan->fresh()->due_reminder_sent_at);

        $notification = $member->notifications()->firstOrFail();
        $this->assertStringContainsString('jatuh tempo', mb_strtolower($notification->data['title']));
        $this->assertSame(route('loans.show', $loan), $notification->data['url']);

        // Running again should not create duplicate notifications.
        SendLoanNotifications::dispatch(2)->handle();
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_send_loan_notifications_job_sends_overdue_reminder(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $loan = app(\App\Services\LoanService::class)->borrow($member, $this->createBook(), $admin);
        $loan->update(['borrowed_at' => today()->subDays(10), 'due_at' => today()->subDays(3)]);

        SendLoanNotifications::dispatch(2)->handle();

        $this->assertDatabaseCount('notifications', 1);
        $this->assertNotNull($loan->fresh()->overdue_notified_at);
        $this->assertStringContainsString('terlambat', mb_strtolower($member->notifications()->firstOrFail()->data['title']));
    }

    public function test_inactive_members_are_skipped_without_failing_the_job(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $loan = app(\App\Services\LoanService::class)->borrow($member, $this->createBook(), $admin);
        $loan->update(['due_at' => today()]);
        $member->update(['status' => 'inactive']);

        SendLoanNotifications::dispatch(2)->handle();

        $this->assertDatabaseCount('notifications', 0);
        $this->assertNotNull($loan->fresh()->due_reminder_sent_at);
    }

    public function test_member_can_only_read_their_own_notification(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $loan = app(\App\Services\LoanService::class)->borrow($owner, $this->createBook(), $admin);
        $owner->notify(new LoanDueSoonNotification($loan));

        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($other)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('loans.show', $loan));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notifications_page_lists_and_marks_all_as_read(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $loan = app(\App\Services\LoanService::class)->borrow($member, $this->createBook(), $admin);
        $member->notify(new LoanDueSoonNotification($loan));

        $this->actingAs($member)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pusat Notifikasi')
            ->assertSee('Buku jatuh tempo');

        $this->actingAs($member)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $member->fresh()->unreadNotifications()->count());
    }

    public function test_guest_cannot_open_the_notifications_page(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }
}
