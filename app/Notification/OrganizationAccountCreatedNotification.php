<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\User;
use App\Notifications\Concerns\UsesDatabaseAndOptionalMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationAccountCreatedNotification extends Notification
{
    use Queueable, UsesDatabaseAndOptionalMail;

    public function __construct(
        public User $account,
        public Organization $organization
    ) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun Organisasi BRMS Telah Dibuat')
            ->greeting("Halo {$this->account->name},")
            ->line("Akun Anda untuk organisasi {$this->organization->name} telah aktif.")
            ->line('Gunakan kredensial sementara yang diberikan oleh admin, dan segera ganti password saat login pertama.')
            ->action('Masuk ke BRMS', route('login'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'organization_account_created',
            'title' => 'Akun Organisasi Aktif',
            'message' => "Selamat datang! Akun organisasi {$this->organization->name} siap digunakan.",
            'organization_id' => $this->organization->id,
        ];
    }
}