<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationSubmittedNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(
        public Reservation $reservation,
        public bool $forAdmin = false
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Pengajuan Reservasi {$this->reservation->reference_code}")
            ->line($this->forAdmin
                ? "Pengajuan reservasi baru untuk {$this->reservation->facilityLabel()} menunggu persetujuan."
                : "Pengajuan reservasi {$this->reservation->reference_code} berhasil dikirim dan menunggu persetujuan admin.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'reservation_submitted',
            'title' => $this->forAdmin ? 'Pengajuan Reservasi Baru' : 'Reservasi Berhasil Diajukan',
            'message' => "{$this->reservation->reference_code} — {$this->reservation->facilityLabel()} ({$this->reservation->formattedSchedule()})",
            'reservation_id' => $this->reservation->id,
        ];
    }
}