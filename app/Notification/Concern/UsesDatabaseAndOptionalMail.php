<?php

namespace App\Notifications\Concerns;

use Illuminate\Notifications\AnonymousNotifiable;

trait UsesDatabaseAndOptionalMail
{
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        $channels = ['database'];
        if (config('mail.default') && config('mail.default') !== 'array') {
            $channels[] = 'mail';
        }

        return $channels;
    }
}