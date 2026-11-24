<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Notifications\LoanDueSoonNotification;
use App\Notifications\LoanOverdueNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Throwable;

class SendLoanNotifications implements ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var int
     */
    public $retryAfter = 60;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    public function __construct(
        public readonly int $dueReminderDays = 2,
        public readonly string $timezone = 'Asia/Jakarta',
    ) {}

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $today = Carbon::now($this->timezone)->startOfDay();

        // Due soon reminders (not yet sent).
        $dueSoon = Loan::with(['user', 'items'])
            ->where('status', Loan::STATUS_ACTIVE)
            ->whereNull('due_reminder_sent_at')
            ->whereDate('due_at', '>=', $today->toDateString())
            ->whereDate('due_at', '<=', $today->copy()->addDays($this->dueReminderDays)->toDateString())
            ->get();

        // Overdue notifications (not yet sent).
        $overdue = Loan::with(['user', 'items'])
            ->where('status', Loan::STATUS_ACTIVE)
            ->whereNull('overdue_notified_at')
            ->whereDate('due_at', '<', $today->toDateString())
            ->get();

        $sent = 0;

        foreach ($dueSoon as $loan) {
            $user = $loan->user;

            if (! $user || ! $user->isActive()) {
                $loan->forceFill(['due_reminder_sent_at' => now()])->save();
                continue;
            }

            try {
                $user->notify(new LoanDueSoonNotification($loan));
                $loan->forceFill(['due_reminder_sent_at' => now()])->save();
                $sent++;
            } catch (Throwable $e) {
                // Log and continue; queue will retry on failure.
                \Illuminate\Support\Facades\Log::warning('Gagal mengirim notifikasi jatuh tempo.', [
                    'loan' => $loan->code,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        foreach ($overdue as $loan) {
            $user = $loan->user;

            if (! $user || ! $user->isActive()) {
                $loan->forceFill(['overdue_notified_at' => now()])->save();
                continue;
            }

            try {
                $user->notify(new LoanOverdueNotification($loan));
                $loan->forceFill(['overdue_notified_at' => now()])->save();
                $sent++;
            } catch (Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal mengirim notifikasi terlambat.', [
                    'loan' => $loan->code,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        \Illuminate\Support\Facades\Log::info("Notifikasi peminjaman dikirim: {$sent} transaksi.");
    }
}
