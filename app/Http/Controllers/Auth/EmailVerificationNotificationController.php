<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationOtp;
use App\Notifications\EmailVerificationOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

        $this->sendOtp($request->user()->id, $request->user());

        return back()->with('status', 'verification-link-sent');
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

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
