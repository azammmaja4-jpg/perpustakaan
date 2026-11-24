<?php

namespace App\Notifications;

use App\Models\BookReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class ReservationFulfilledNotification extends Notification
{
    use Queueable;

    public function __construct(public BookReservation $reservation) {}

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
        $book = $this->reservation->book;

        return [
            'title' => 'Reservasi buku tersedia',
            'message' => "Buku \"{$book->title}\" yang Anda reservasi kini tersedia. Segera pinjam sebelum reservasi kedaluwarsa.",
            'url' => route('catalog.show', $book),
            'icon' => 'book-open',
            'tone' => 'success',
            'reservation_id' => $this->reservation->id,
            'book_id' => $book->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $book = $this->reservation->book;

        return (new MailMessage)
            ->subject('Reservasi buku tersedia: '.$book->title)
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Buku \"{$book->title}\" yang Anda reservasi kini tersedia.")
            ->line('Segera lakukan peminjaman sebelum reservasi kedaluwarsa.')
            ->action('Lihat Buku', route('catalog.show', $book))
            ->salutation('Perpustakaan Azam');
    }
}
