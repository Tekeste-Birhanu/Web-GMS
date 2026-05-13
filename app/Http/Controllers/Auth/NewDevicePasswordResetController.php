<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

class NewDevicePasswordResetController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(Request $request, User $user): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            $this->auditLogger->log($request, 'security.new_device_not_me_invalid_link', $user, [
                'target_user_id' => $user->id,
            ]);

            abort(403);
        }

        $this->auditLogger->log($request, 'security.new_device_not_me_clicked', $user, [
            'target_user_id' => $user->id,
        ]);

        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $token = Password::broker()->createToken($user);

        $this->auditLogger->log($request, 'security.password_reset_link_issued_from_alert', $user, [
            'target_user_id' => $user->id,
            'expires_in_minutes' => (int) config('auth.passwords.users.expire', 60),
        ]);

        return redirect()->route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);
    }
}
