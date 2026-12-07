<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to a client when a secretary activates their account after linking it
 * to a resident record.
 */
class ClientAccountApprovedNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'category' => 'account',
            'title' => 'Account approved',
            'message' => 'Your resident account has been verified and activated. You can now request documents online.',
            'url' => route('portal.dashboard'),
        ];
    }
}
