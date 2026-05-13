<?php

namespace App\Notifications;

use App\Support\NotifiableMailLocale;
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
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return NotifiableMailLocale::using($notifiable, function () use ($notifiable): MailMessage {
            $vehicle = trim((string) ($this->vehiclePlate ?? '').' '.(string) ($this->vehicleModel ?? ''));
            $vehicleText = $vehicle !== '' ? $vehicle : __('your vehicle');

            return (new MailMessage)
                ->subject(__('Service Completed - Request #:id', ['id' => $this->serviceRequestId]))
                ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
                ->line(__('Your service request #:id has been completed.', ['id' => $this->serviceRequestId]))
                ->line(__('Vehicle: :vehicle', ['vehicle' => $vehicleText]))
                ->line(__('Please visit the garage reception for payment and pickup.'))
                ->action(__('View Request'), route('service-requests.show', $this->serviceRequestId));
        });
    }
}
