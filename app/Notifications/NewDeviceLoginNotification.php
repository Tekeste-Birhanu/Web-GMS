<?php

namespace App\Notifications;

use App\Support\NotifiableMailLocale;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDeviceLoginNotification extends Notification
{
    public function __construct(
        private readonly ?string $userAgent,
        private readonly ?string $ip,
        private readonly CarbonInterface $loggedInAt,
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
        return NotifiableMailLocale::using($notifiable, fn () => (new MailMessage)
            ->subject(__('New sign-in to your account'))
            ->line(__('We noticed a sign-in to your account from a browser we have not seen you use before.'))
            ->line(__('Time: :time', ['time' => $this->loggedInAt->timezone(config('app.timezone'))->toDayDateTimeString()]))
            ->line(__('Browser / app: :ua', ['ua' => $this->userAgent !== null && $this->userAgent !== '' ? $this->userAgent : __('Unknown')]))
            ->line(__('IP address: :ip', ['ip' => $this->ip !== null && $this->ip !== '' ? $this->ip : __('Unknown')]))
            ->action(__('Reset password'), url(route('password.request', absolute: false)))
            ->line(__('If this was you, you can ignore this email. If you do not recognize this activity, reset your password and contact support.'))
            ->salutation(__('Rohobot Garage')));
    }
}
