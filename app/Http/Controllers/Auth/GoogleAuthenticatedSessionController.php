<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationOtpSender;
use App\Support\AuditLogger;
use App\Support\GoogleAuthIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly EmailVerificationOtpSender $emailVerificationOtpSender,
    ) {}

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function redirectForEmailChange(Request $request): RedirectResponse
    {
        if (! $request->user()?->mustConfirmEmailChangeWithGoogle()) {
            return redirect()->route('profile.edit');
        }

        if (! $request->session()->has(GoogleAuthIntent::PENDING_EMAIL)) {
            return redirect()->route('profile.edit')
                ->withErrors(['email' => __('No pending email change was found. Please save your profile again.')]);
        }

        $request->session()->put(
            GoogleAuthIntent::SESSION_INTENT,
            GoogleAuthIntent::CONFIRM_EMAIL_CHANGE
        );

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->redirectAfterGoogleFailure($request, __('Google authentication failed. Please try again.'));
        }

        $googleId = $googleUser->getId();
        $email = strtolower((string) $googleUser->getEmail());

        if ($googleId === null || $email === '') {
            return $this->redirectAfterGoogleFailure($request, __('Google did not return the required account details.'));
        }

        $intent = $request->session()->get(GoogleAuthIntent::SESSION_INTENT);

        if ($intent === GoogleAuthIntent::CONFIRM_EMAIL_CHANGE && Auth::check()) {
            return $this->handleEmailChangeConfirmation($request, $googleId);
        }

        return $this->handleLoginOrRegistration($request, $googleUser, $googleId, $email);
    }

    private function handleEmailChangeConfirmation(Request $request, string $googleId): RedirectResponse
    {
        $user = $request->user();
        $pendingEmail = $request->session()->get(GoogleAuthIntent::PENDING_EMAIL);

        if (! is_string($pendingEmail) || $pendingEmail === '') {
            $this->clearEmailChangeSession($request);

            return redirect()->route('profile.edit')
                ->withErrors(['email' => __('No pending email change was found. Please try again.')]);
        }

        if ((string) $user->google_id !== $googleId) {
            $this->clearEmailChangeSession($request);

            return redirect()->route('profile.edit')
                ->withErrors(['email' => __('Google account mismatch. Please confirm with the Google account linked to this profile.')]);
        }

        $before = ['email' => $user->email, 'email_locale' => $user->email_locale];

        $user->forceFill([
            'email' => strtolower($pendingEmail),
            'email_locale' => $request->session()->get(GoogleAuthIntent::PENDING_EMAIL_LOCALE, $user->email_locale),
            'email_verified_at' => null,
        ])->save();

        $this->clearEmailChangeSession($request);

        $this->auditLogger->log($request, 'profile.email_changed_via_google', $user, [
            'before' => $before,
            'after' => ['email' => $user->email, 'email_locale' => $user->email_locale],
        ]);

        $this->emailVerificationOtpSender->send($user->fresh());

        return redirect()->route('verification.notice')
            ->with('status', 'email-changed-verification-required');
    }

    private function handleLoginOrRegistration(
        Request $request,
        mixed $googleUser,
        string $googleId,
        string $email,
    ): RedirectResponse {
        $user = User::query()->where('google_id', $googleId)->first();

        if ($user) {
            if (strcasecmp($email, (string) $user->email) !== 0) {
                return redirect()->route('login')->withErrors([
                    'email' => __('Your account email was updated. Sign in with your new email address after verifying it, or use email/phone and password.'),
                ]);
            }

            $user->forceFill([
                'auth_provider' => 'google',
                'google_id' => $googleId,
                'google_avatar' => $googleUser->getAvatar(),
                'name' => $user->name ?: $googleUser->getName(),
            ])->save();
        } else {
            $user = User::query()->where('email', $email)->first();

            if ($user) {
                if (filled($user->google_id) && (string) $user->google_id !== $googleId) {
                    return redirect()->route('login')->withErrors([
                        'email' => __('This email is linked to a different Google account.'),
                    ]);
                }

                if (strcasecmp($email, (string) $user->email) !== 0) {
                    return redirect()->route('login')->withErrors([
                        'email' => __('Your account email was updated. Sign in with your new email address after verifying it, or use email/phone and password.'),
                    ]);
                }

                $user->forceFill([
                    'auth_provider' => 'google',
                    'google_id' => $googleId,
                    'google_avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'name' => $user->name ?: $googleUser->getName(),
                ])->save();
            } else {
                $supportedLocales = config('app.supported_locales', ['en', 'am']);
                $appLocale = app()->getLocale();

                $user = User::create([
                    'name' => $googleUser->getName() ?: Arr::first(explode('@', $email), default: 'Google User'),
                    'phone' => null,
                    'address' => null,
                    'profile_photo_path' => null,
                    'auth_provider' => 'google',
                    'google_id' => $googleId,
                    'google_avatar' => $googleUser->getAvatar(),
                    'role' => 'customer',
                    'is_active' => true,
                    'locale' => in_array($appLocale, $supportedLocales, true) ? $appLocale : 'en',
                    'email_locale' => null,
                    'email' => $email,
                    'password' => Hash::make(Str::random(40)),
                    'password_set_at' => null,
                    'email_verified_at' => now(),
                    'profile_completed_at' => null,
                ]);
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if (! $user->hasVerifiedEmail()) {
            try {
                $this->emailVerificationOtpSender->send($user);
                session()->flash('status', 'verification-link-sent');
            } catch (Throwable $exception) {
                report($exception);
                $this->auditLogger->log($request, 'auth.verification_otp_failed', $user, [
                    'context' => 'google_login_unverified_email',
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $exception->getMessage(),
                ]);
                session()->flash('verification_warning', __('Unable to send verification OTP right now. Please use "Resend Verification OTP".'));
            }

            return redirect()->route('verification.notice');
        }

        if (
            $user->role === 'customer'
            && $user->auth_provider === 'google'
            && ! $user->hasCompletedProfile()
        ) {
            return redirect()->route('profile.complete.show');
        }

        return redirect()->intended($this->homeRoute($user->role));
    }

    private function redirectAfterGoogleFailure(Request $request, string $message): RedirectResponse
    {
        if (
            Auth::check()
            && $request->session()->get(GoogleAuthIntent::SESSION_INTENT) === GoogleAuthIntent::CONFIRM_EMAIL_CHANGE
        ) {
            return redirect()->route('profile.edit')->withErrors(['email' => $message]);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function clearEmailChangeSession(Request $request): void
    {
        $request->session()->forget([
            GoogleAuthIntent::SESSION_INTENT,
            GoogleAuthIntent::PENDING_EMAIL,
            GoogleAuthIntent::PENDING_EMAIL_LOCALE,
        ]);
    }

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
