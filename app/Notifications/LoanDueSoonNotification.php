<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class LoanDueSoonNotification extends Notification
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
        $days = max(0, (int) today()->diffInDays($this->loan->due_at, false));

        return [
            'title' => 'Buku jatuh tempo '.($days === 0 ? 'hari ini' : "dalam {$days} hari"),
            'message' => "Transaksi {$this->loan->code} ({$this->itemsSummary()}) harus dikembalikan paling lambat ".$this->loan->due_at->translatedFormat('d F Y').'.',
            'url' => route('loans.show', $this->loan),
            'icon' => 'clock',
            'tone' => 'warning',
            'loan_id' => $this->loan->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat jatuh tempo '.$this->loan->code)
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Peminjaman {$this->loan->code} berisi {$this->itemsSummary()} akan jatuh tempo pada ".$this->loan->due_at->translatedFormat('d F Y').'.')
            ->line('Kembalikan buku tepat waktu untuk menghindari denda keterlambatan.')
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
