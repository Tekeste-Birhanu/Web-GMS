<?php

namespace App\Notifications;

use App\Support\NotifiableMailLocale;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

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
        $resetUrl = URL::temporarySignedRoute(
            'security.new-device.reset-password',
            now()->addMinutes(30),
            ['user' => $notifiable->getKey()]
        );

        return NotifiableMailLocale::using($notifiable, fn () => (new MailMessage)
            ->subject(__('New sign-in to your account'))
            ->line(__('We noticed a sign-in to your account from a browser we have not seen you use before.'))
            ->line(__('Time: :time', ['time' => $this->loggedInAt->timezone(config('app.timezone'))->toDayDateTimeString()]))
            ->line(__('Browser / app: :ua', ['ua' => $this->userAgent !== null && $this->userAgent !== '' ? $this->userAgent : __('Unknown')]))
            ->line(__('IP address: :ip', ['ip' => $this->ip !== null && $this->ip !== '' ? $this->ip : __('Unknown')]))
            ->action(__('This was not me - reset password now'), $resetUrl)
            ->line(__('If this was you, you can ignore this email.'))
            ->line(__('If you do not recognize this activity, use the button above to reset your password immediately. Completing reset signs out every session on all devices.'))
            ->salutation(__('Rohobot Garage')));
    }
}
