<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationApprovedNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(public Reservation $reservation) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Reservasi Disetujui: {$this->reservation->reference_code}")
            ->line("Reservasi Anda untuk {$this->reservation->facilityLabel()} pada {$this->reservation->formattedSchedule()} telah DISETUJUI.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'reservation_approved',
            'title' => 'Reservasi Disetujui',
            'message' => "{$this->reservation->reference_code} untuk {$this->reservation->facilityLabel()} telah disetujui.",
            'reservation_id' => $this->reservation->id,
        ];
    }
}