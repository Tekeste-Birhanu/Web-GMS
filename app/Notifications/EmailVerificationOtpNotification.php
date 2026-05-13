<?php

namespace App\Notifications;

use App\Support\NotifiableMailLocale;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationOtpNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $code) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return NotifiableMailLocale::using($notifiable, fn () => (new MailMessage)
            ->subject(__('Verify Your Email - OTP Code'))
            ->line(__('Use this one-time code to verify your email address:'))
            ->line(__('OTP: :code', ['code' => $this->code]))
            ->line(__('This code expires in 10 minutes.'))
            ->line(__('If you did not create an account, no further action is required.')));
    }
}
