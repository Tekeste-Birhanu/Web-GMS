<?php

namespace App\Support;

use App\Notifications\ServiceRequestUpdatedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class NotificationHelper
{
    /**
     * @param  iterable<int, object>  $recipients
     */
    public static function sendServiceUpdate(
        iterable $recipients,
        int $serviceRequestId,
        string $key,
        string $title,
        string $message,
        int $dedupeMinutes = 5,
        ?string $url = null,
    ): void {
        $users = collect($recipients)
            ->filter()
            ->unique('id')
            ->values();

        if ($users->isEmpty()) {
            return;
        }

        $cutoff = Carbon::now()->subMinutes($dedupeMinutes);

        $sendTo = $users->filter(function ($user) use ($serviceRequestId, $key, $cutoff) {
            if (! method_exists($user, 'notifications')) {
                return false;
            }

            return ! $user->notifications()
                ->where('data->service_request_id', $serviceRequestId)
                ->where('data->key', $key)
                ->where('created_at', '>=', $cutoff)
                ->exists();
        });

        if ($sendTo->isEmpty()) {
            return;
        }

        Notification::send($sendTo, new ServiceRequestUpdatedNotification(
            $serviceRequestId,
            $title,
            $message,
            $key,
            $url,
        ));
    }
}
