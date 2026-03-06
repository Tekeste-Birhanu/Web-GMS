<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceCompletedEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $serviceRequestId,
        private readonly ?string $vehiclePlate,
        private readonly ?string $vehicleModel,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $vehicle = trim((string) ($this->vehiclePlate ?? '').' '.(string) ($this->vehicleModel ?? ''));
        $vehicleText = $vehicle !== '' ? $vehicle : 'your vehicle';

        return (new MailMessage)
            ->subject('Service Completed - Request #'.$this->serviceRequestId)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your service request #'.$this->serviceRequestId.' has been completed.')
            ->line('Vehicle: '.$vehicleText)
            ->line('Please visit the garage reception for payment and pickup.')
            ->action('View Request', route('service-requests.show', $this->serviceRequestId));
    }
}

