<?php

namespace App\Services;

use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;

class EmailVerificationOtpSender
{
    public function send(User $user): void
    {
        $otpCode = (string) random_int(100000, 999999);

        EmailVerificationOtp::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'code_hash' => hash('sha256', $otpCode),
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
            ]
        );

        $user->notify(new EmailVerificationOtpNotification($otpCode));
    }
}
