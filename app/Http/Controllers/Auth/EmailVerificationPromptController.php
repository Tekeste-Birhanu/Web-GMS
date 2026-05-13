<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationOtp;
use App\Notifications\EmailVerificationOtpNotification;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EmailVerificationPromptController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($this->homeRoute($request->user()->role));
        }

        $otp = EmailVerificationOtp::query()->where('user_id', $request->user()->id)->first();

        $shouldSendOtp = ! $otp
            || $otp->expires_at->isPast()
            || $otp->updated_at->lt(now()->subMinute());

        if ($shouldSendOtp) {
            $otpCode = (string) random_int(100000, 999999);

            EmailVerificationOtp::query()->updateOrCreate(
                ['user_id' => $request->user()->id],
                [
                    'code_hash' => hash('sha256', $otpCode),
                    'expires_at' => now()->addMinutes(10),
                    'attempts' => 0,
                ]
            );

            try {
                $request->user()->notify(new EmailVerificationOtpNotification($otpCode));
                session()->flash('status', 'verification-link-sent');
            } catch (Throwable $exception) {
                report($exception);
                $this->auditLogger->log($request, 'auth.verification_otp_failed', $request->user(), [
                    'context' => 'verification_prompt',
                    'user_id' => $request->user()->id,
                    'email' => $request->user()->email,
                    'error' => $exception->getMessage(),
                ]);
                session()->flash('verification_warning', __('Unable to send verification OTP right now. Please try resend.'));
            }
        }

        return view('auth.verify-email', [
            'resendAvailableIn' => $this->resendAvailableIn($request->user()->id),
        ]);
    }

    private function resendAvailableIn(int $userId): int
    {
        $otp = EmailVerificationOtp::query()->where('user_id', $userId)->first();

        if (! $otp) {
            return 0;
        }

        return max(0, 60 - (int) $otp->updated_at->diffInSeconds(now()));
    }

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
