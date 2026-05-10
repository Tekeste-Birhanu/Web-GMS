<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => $this->normalizePhone($request->input('phone')),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^\+251\d{9}$/', 'unique:'.User::class],
            'address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => 'customer',
            'is_active' => true,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        Auth::login($user);

        $this->sendOtp($request, $user->id, $user);

        return redirect(route('verification.notice'));
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $normalized = preg_replace('/[\s\-\(\)\.]/', '', trim($phone));

        if (str_starts_with($normalized, '0')) {
            return '+251'.substr($normalized, 1);
        }

        if (str_starts_with($normalized, '251')) {
            return '+'.$normalized;
        }

        return $normalized;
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
            logger()->warning('Failed to send verification OTP email', [
                'user_id' => $user->id ?? null,
                'email' => $user->email ?? null,
            ]);
            $this->auditLogger->log($request, 'auth.verification_otp_failed', is_object($user) ? ($user->id ?? null) : null, [
                'context' => 'registration',
                'user_id' => $user->id ?? null,
                'email' => $user->email ?? null,
                'error' => $exception->getMessage(),
            ]);
            session()->flash('verification_warning', __('Your account was created, but we could not send a verification OTP. Please use "Resend Verification OTP".'));
        }
    }
}
