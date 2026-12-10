<?php

namespace App\Notifications;

use App\Models\OrganizationApplication;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationApplicationApprovedNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(public OrganizationApplication $application) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengajuan Organisasi Disetujui - BRMS')
            ->greeting("Halo {$this->application->contact_person},")
            ->line("Pengajuan organisasi \"{$this->application->organization_name}\" telah disetujui oleh admin.")
            ->line('Admin akan segera menerbitkan akun login untuk organisasi Anda.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'organization_application_approved',
            'title' => 'Pengajuan Organisasi Disetujui',
            'message' => "Organisasi {$this->application->organization_name} telah diverifikasi.",
            'application_id' => $this->application->id,
        ];
    }
}