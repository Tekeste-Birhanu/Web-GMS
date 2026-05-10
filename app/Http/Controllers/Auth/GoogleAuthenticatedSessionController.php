<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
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
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => __('Google authentication failed. Please try again.'),
            ]);
        }

        $googleId = $googleUser->getId();
        $email = strtolower((string) $googleUser->getEmail());

        if ($googleId === null || $email === '') {
            return redirect()->route('login')->withErrors([
                'email' => __('Google did not return the required account details.'),
            ]);
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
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

        Auth::login($user, true);
        $request->session()->regenerate();

        if (
            $user->role === 'customer'
            && $user->auth_provider === 'google'
            && ! $user->hasCompletedProfile()
        ) {
            return redirect()->route('profile.complete.show');
        }

        return redirect()->intended($this->homeRoute($user->role));
    }

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
