<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationOtp;
use App\Notifications\EmailVerificationOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($this->homeRoute($request->user()->role));
        }

        $resendAvailableIn = $this->resendAvailableIn($request->user()->id);

        if ($resendAvailableIn > 0) {
            return back()
                ->with('resend_available_in', $resendAvailableIn)
                ->with('verification_warning', __('Please wait :seconds seconds before requesting another OTP.', [
                    'seconds' => $resendAvailableIn,
                ]));
        }

        $hourlyLimitAvailableIn = $this->hourlyLimitAvailableIn($request->user()->id);

        if ($hourlyLimitAvailableIn > 0) {
            return back()
                ->with('verification_warning', __('Too many OTP requests. Please try again in :minutes minutes.', [
                    'minutes' => (int) ceil($hourlyLimitAvailableIn / 60),
                ]));
        }

        $this->sendOtp($request->user()->id, $request->user());
        RateLimiter::hit($this->hourlyLimitKey($request->user()->id), 3600);

        return back()
            ->with('status', 'verification-link-sent')
            ->with('resend_available_in', 60);
    }

    private function sendOtp(int $userId, object $user): void
    {
        $otpCode = (string) random_int(100000, 999999);

        EmailVerificationOtp::query()->updateOrCreate(
            ['user_id' => $userId],
            [
                'code_hash' => hash('sha256', $otpCode),
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
            ]
        );

        $user->notify(new EmailVerificationOtpNotification($otpCode));
    }

    private function resendAvailableIn(int $userId): int
    {
        $otp = EmailVerificationOtp::query()->where('user_id', $userId)->first();

        if (! $otp) {
            return 0;
        }

        return max(0, 60 - (int) $otp->updated_at->diffInSeconds(now()));
    }

    private function hourlyLimitAvailableIn(int $userId): int
    {
        $key = $this->hourlyLimitKey($userId);

        if (! RateLimiter::tooManyAttempts($key, 5)) {
            return 0;
        }

        return RateLimiter::availableIn($key);
    }

    private function hourlyLimitKey(int $userId): string
    {
        return 'verification-otp-resend:'.$userId;
    }

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
