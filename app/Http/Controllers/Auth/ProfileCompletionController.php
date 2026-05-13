<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileCompletionController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.complete-profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'phone' => $this->normalizePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'phone' => [
                'required',
                'regex:/^\+251[79]\d{8}$/',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'city' => ['required', 'string', 'max:120'],
            'kebele' => ['required', 'string', 'max:120'],
        ]);

        $user->forceFill([
            'phone' => $validated['phone'],
            'address' => trim($validated['city']).', '.trim($validated['kebele']),
            'profile_completed_at' => now(),
        ])->save();

        return redirect()->intended($this->homeRoute($user->role));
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

    private function homeRoute(string $role): string
    {
        return $role === 'customer'
            ? route('service-requests.index', absolute: false)
            : route('dashboard', absolute: false);
    }
}
