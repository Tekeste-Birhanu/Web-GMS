<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ServiceRequestUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $serviceRequestId,
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $key = null,
        private readonly ?string $url = null,
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'key' => $this->key,
            'service_request_id' => $this->serviceRequestId,
            'url' => $this->url ?? route('service-requests.show', $this->serviceRequestId),
        ];
    }
}
