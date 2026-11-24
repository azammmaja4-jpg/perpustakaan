<?php

namespace App\Notifications;

use App\Models\FinePayment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class FinePaymentReviewedNotification extends Notification
{
    use Queueable;

    public function __construct(public FinePayment $payment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = config('library.notifications.channels', ['database']);

        return Collection::make($channels)->contains('database') ? $channels : array_merge(['database'], $channels);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $verified = $this->payment->status === FinePayment::STATUS_VERIFIED;

        return [
            'title' => $verified ? 'Pembayaran denda diverifikasi' : 'Pembayaran denda ditolak',
            'message' => 'Pembayaran denda #'.$this->payment->fine_id.' sebesar Rp'.number_format((float) $this->payment->amount, 0, ',', '.').($verified ? ' telah diterima.' : ' ditolak. Silakan ajukan ulang dengan bukti yang benar.'),
            'url' => route('fines.show', $this->payment->fine_id),
            'icon' => $verified ? 'circle-check' : 'alert-triangle',
            'tone' => $verified ? 'success' : 'danger',
            'fine_id' => $this->payment->fine_id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verified = $this->payment->status === FinePayment::STATUS_VERIFIED;

        return (new MailMessage)
            ->subject($verified ? 'Pembayaran denda diterima' : 'Pembayaran denda ditolak')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pengajuan pembayaran denda #'.$this->payment->fine_id.' sebesar Rp'.number_format((float) $this->payment->amount, 0, ',', '.').($verified ? ' telah diverifikasi.' : ' ditolak oleh admin.'))
            ->action('Lihat Detail Denda', route('fines.show', $this->payment->fine_id))
            ->salutation('Perpustakaan Azam');
    }
}
