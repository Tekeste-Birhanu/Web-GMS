<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationOtp;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailOtpController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($this->homeRoute($user->role).'?verified=1');
        }

        $record = EmailVerificationOtp::query()->where('user_id', $user->id)->first();

        if (! $record) {
            return back()->withErrors(['otp' => 'No OTP found. Please resend verification code.']);
        }

        if ($record->expires_at->isPast()) {
            return back()->withErrors(['otp' => 'OTP expired. Please request a new one.']);
        }

        if ($record->attempts >= 5) {
            return back()->withErrors(['otp' => 'Too many invalid attempts. Please request a new OTP.']);
        }

        if (! hash_equals($record->code_hash, hash('sha256', $request->string('otp')->toString()))) {
            $record->increment('attempts');

            return back()->withErrors(['otp' => 'Invalid OTP code.']);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $record->delete();

        return redirect()->intended($this->homeRoute($user->role).'?verified=1');
    }

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
