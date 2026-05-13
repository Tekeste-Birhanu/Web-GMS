<?php

namespace App\Notifications;

use App\Support\NotifiableMailLocale;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffAccountSetupNotification extends Notification
{
    public function __construct(
        #[\SensitiveParameter]
        private readonly string $token,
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
        $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return NotifiableMailLocale::using($notifiable, fn () => (new MailMessage)
            ->subject(__('Set up your staff account'))
            ->greeting(__('Hello!'))
            ->line(__('An administrator created a staff account for you at Rohobot Garage. Use the button below to set your password.'))
            ->action(__('Set password'), $this->setupUrl($notifiable))
            ->line(__('This link will expire in :count minutes.', ['count' => $expireMinutes]))
            ->line(__('If you did not expect this account, you can ignore this message.'))
            ->salutation(__('Rohobot Garage')));
    }

    private function setupUrl(object $notifiable): string
    {
        return url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
