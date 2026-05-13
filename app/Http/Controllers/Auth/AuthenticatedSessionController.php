<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\EmailVerificationOtp;
use App\Notifications\EmailVerificationOtpNotification;
use App\Notifications\NewDeviceLoginNotification;
use App\Services\LoginDeviceRecorder;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly LoginDeviceRecorder $loginDeviceRecorder,
    ) {}

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        $this->auditLogger->log($request, 'auth.login_success', $user, [
            'role' => $user?->role,
            'email' => $user?->email,
            'phone' => $user?->phone,
        ]);

        $isNewDevice = $this->loginDeviceRecorder->record($user, $request);

        if ($isNewDevice && $user->hasVerifiedEmail()) {
            try {
                $user->notify(new NewDeviceLoginNotification(
                    $request->userAgent(),
                    $request->ip(),
                    now(),
                ));

                $this->auditLogger->log($request, 'security.new_device_alert_sent', $user, [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            } catch (Throwable $exception) {
                $this->auditLogger->log($request, 'security.new_device_alert_failed', $user, [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'error' => $exception->getMessage(),
                ]);
                report($exception);
            }
        }

        if (! $user->hasVerifiedEmail()) {
            $this->sendOtp($request, $user->id, $user);

            return redirect(route('verification.notice'));
        }

        return redirect()->intended($this->homeRoute($user->role));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogger->log($request, 'auth.logout', $user, [
                'role' => $user->role,
                'email' => $user->email,
            ]);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login', ['logged_out' => 1]);
    }

    private function sendOtp(Request $request, int $userId, object $user): void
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

        try {
            $user->notify(new EmailVerificationOtpNotification($otpCode));
            session()->flash('status', 'verification-link-sent');
        } catch (Throwable $exception) {
            report($exception);
            $this->auditLogger->log($request, 'auth.verification_otp_failed', is_object($user) ? ($user->id ?? null) : null, [
                'context' => 'login_unverified_email',
                'user_id' => $user->id ?? null,
                'email' => $user->email ?? null,
                'error' => $exception->getMessage(),
            ]);
            session()->flash('verification_warning', __('Unable to send verification OTP right now. Please use "Resend Verification OTP".'));
        }
    }

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
