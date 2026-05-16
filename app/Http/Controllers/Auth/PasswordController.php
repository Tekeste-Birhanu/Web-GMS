<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\FlushUserWebSessions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Rules\DifferentFromCurrentPassword;
use App\Support\StrongPassword;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $rules = [
            'password' => ['required', 'confirmed', StrongPassword::rule()],
        ];

        if ($user?->password_set_at !== null) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password'][] = new DifferentFromCurrentPassword($user);
        }

        $validated = $request->validateWithBag('updatePassword', $rules);

        $user->update([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
            'password_set_at' => now(),
        ]);

        FlushUserWebSessions::forUser($user->id, $request->session()->getId());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => __('Saved.'),
                'google_note' => __('You can still log in with Google.'),
                'status' => 'password-updated',
            ]);
        }

        return back()->with('status', 'password-updated');
    }
}
