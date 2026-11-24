<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class LoanOverdueNotification extends Notification
{
    use Queueable;

    public function __construct(public Loan $loan) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $days = $this->loan->lateDays();

        return [
            'title' => "Peminjaman terlambat {$days} hari",
            'message' => "Transaksi {$this->loan->code} ({$this->itemsSummary()}) melewati jatuh tempo ".$this->loan->due_at->translatedFormat('d F Y').'. Segera kembalikan buku.',
            'url' => route('loans.show', $this->loan),
            'icon' => 'alert-triangle',
            'tone' => 'danger',
            'loan_id' => $this->loan->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $days = $this->loan->lateDays();

        return (new MailMessage)
            ->subject('Peminjaman terlambat: '.$this->loan->code)
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Peminjaman {$this->loan->code} berisi {$this->itemsSummary()} telah terlambat {$days} hari.")
            ->line($notifiable->isVvip()
                ? 'Sebagai anggota VVIP, denda keterlambatan Anda dibebaskan. Tetap kembalikan buku segera.'
                : 'Denda keterlambatan Rp3.000 per hari akan dihitung saat buku dikembalikan.')
            ->action('Lihat Detail Peminjaman', route('loans.show', $this->loan))
            ->salutation('Perpustakaan Azam');
    }

    /**
     * @return array<int, string>
     */
    private function channels(): array
    {
        $channels = config('library.notifications.channels', ['database']);

        return Collection::make($channels)->contains('database') ? $channels : array_merge(['database'], $channels);
    }

    private function itemsSummary(): string
    {
        $titles = $this->loan->items->pluck('title_snapshot')->take(3)->implode(', ');
        $extra = max(0, $this->loan->items->count() - 3);

        return $extra > 0 ? "{$titles}, dan {$extra} buku lain" : $titles;
    }
}
