<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationRejectedNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(public Reservation $reservation) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Reservasi Ditolak: {$this->reservation->reference_code}")
            ->line("Reservasi Anda untuk {$this->reservation->facilityLabel()} ditolak.")
            ->line("Alasan: {$this->reservation->rejection_reason}");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'reservation_rejected',
            'title' => 'Reservasi Ditolak',
            'message' => "{$this->reservation->reference_code} ditolak: {$this->reservation->rejection_reason}",
            'reservation_id' => $this->reservation->id,
        ];
    }
}