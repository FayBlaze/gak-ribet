<?php

namespace App\Notifications;

use App\Models\OrganizationApplication;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationApplicationRejectedNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(public OrganizationApplication $application) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengajuan Organisasi Ditolak - BRMS')
            ->greeting("Halo {$this->application->contact_person},")
            ->line("Pengajuan organisasi \"{$this->application->organization_name}\" belum dapat disetujui.")
            ->line("Alasan: {$this->application->rejection_reason}");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'organization_application_rejected',
            'title' => 'Pengajuan Organisasi Ditolak',
            'message' => "Pengajuan {$this->application->organization_name} ditolak: {$this->application->rejection_reason}",
            'application_id' => $this->application->id,
        ];
    }
}