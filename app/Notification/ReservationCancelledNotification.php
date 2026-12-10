<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationCancelledNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(public Reservation $reservation) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Reservasi Dibatalkan: {$this->reservation->reference_code}")
            ->line("Reservasi {$this->reservation->reference_code} untuk {$this->reservation->facilityLabel()} telah dibatalkan.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'reservation_cancelled',
            'title' => 'Reservasi Dibatalkan',
            'message' => "{$this->reservation->reference_code} telah dibatalkan.",
            'reservation_id' => $this->reservation->id,
        ];
    }
}