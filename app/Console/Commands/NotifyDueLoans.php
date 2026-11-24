<?php

namespace App\Console\Commands;

use App\Jobs\SendLoanNotifications;
use Illuminate\Console\Command;

class NotifyDueLoans extends Command
{
    protected $signature = 'loans:notify-due
                            {--days= : Jumlah hari sebelum jatuh tempo untuk mengirim pengingat}
                            {--queue : Kirim notifikasi melalui queue (async) secara default}';

    protected $description = 'Kirim pengingat jatuh tempo dan peringatan keterlambatan peminjaman';

    public function handle(): int
    {
        $days = $this->option('days') !== null
            ? max(0, (int) $this->option('days'))
            : (int) config('library.notifications.due_reminder_days', 2);

        $useQueue = (bool) $this->option('queue');

        if ($useQueue) {
            SendLoanNotifications::dispatch($days)
                ->onQueue('notifications');

            $this->info("Notifikasi dilemukan ke queue 'notifications' (reminder {$days} hari).");

            return self::SUCCESS;
        }

        $dueSoonCount = \App\Models\Loan::with(['user', 'items'])
            ->where('status', \App\Models\Loan::STATUS_ACTIVE)
            ->whereNull('due_reminder_sent_at')
            ->whereDate('due_at', '>=', today()->toDateString())
            ->whereDate('due_at', '<=', today()->copy()->addDays($days)->toDateString())
            ->count();

        $overdueCount = \App\Models\Loan::with(['user', 'items'])
            ->where('status', \App\Models\Loan::STATUS_ACTIVE)
            ->whereNull('overdue_notified_at')
            ->whereDate('due_at', '<', today()->toDateString())
            ->count();

        $this->info("Pengingat jatuh tempo ({$days} hari): {$dueSoonCount} transaksi.");
        $this->info("Peringatan terlambat: {$overdueCount} transaksi.");
        $this->info("Gunakan --queue untuk mengirim notifikasi secara async melalui queue worker.");

        return self::SUCCESS;
    }
}
