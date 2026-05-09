<?php

namespace App\Notifications;

use App\Support\NotifiableMailLocale;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerAccountActivationNotification extends Notification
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
            ->subject(__('Activate your account'))
            ->greeting(__('Hello!'))
            ->line(__('Your account was created at Rohobot Garage. Use the button below to choose a password and activate your online access.'))
            ->action(__('Set password'), $this->activationUrl($notifiable))
            ->line(__('This link will expire in :count minutes.', ['count' => $expireMinutes]))
            ->line(__('If you did not visit our garage or expect this email, you can ignore this message.'))
            ->salutation(__('Rohobot Garage')));
    }

    private function activationUrl(object $notifiable): string
    {
        return url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
