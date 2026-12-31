<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\IntegrationPushNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class IntegrationPush
{
    public static function send($users, string $title, string $message, string $url, string $tag): void
    {
        if (!config('webpush.vapid.public_key') || !config('webpush.vapid.private_key')) {
            return;
        }

        $recipients = $users instanceof Collection ? $users : collect($users);
        $recipients = $recipients->filter(fn ($user) => $user instanceof User);

        if ($recipients->isNotEmpty()) {
            try {
                Notification::send($recipients, new IntegrationPushNotification($title, $message, $url, $tag));
            } catch (\\Throwable $exception) {
                // Push is best-effort and must never interrupt a committed stock transfer.
                report($exception);
            }
        }
    }
}
