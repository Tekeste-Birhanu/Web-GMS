<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'email_locale' => $user->email_locale,
            'phone' => $user->phone,
            'address' => $user->address,
            'profile_photo_path' => $user->profile_photo_path,
        ];

        $validated = $request->validated();

        if ($user->isCustomer()) {
            $validated['address'] = trim($validated['city']).', '.trim($validated['kebele']);
            unset($validated['city'], $validated['kebele']);
            $user->fill(Arr::except($validated, ['profile_photo', 'remove_profile_photo']));
        } else {
            unset($validated['city'], $validated['kebele']);
            $user->fill(Arr::only($validated, ['phone', 'email', 'email_locale']));
        }

        if (($validated['remove_profile_photo'] ?? false) && $user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $user->profile_photo_path = null;
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->profile_photo_path = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->auditLogger->log($request, 'profile.updated', $user, [
            'before' => $before,
            'after' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_locale' => $user->email_locale,
                'phone' => $user->phone,
                'address' => $user->address,
                'profile_photo_path' => $user->profile_photo_path,
            ],
        ]);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'customer') {
            return back()->withErrors([
                'account' => 'Only customer accounts can be deleted from profile settings.',
            ], 'userDeletion');
        }

        if ($user->password_set_at !== null) {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);
        } else {
            $request->validateWithBag('userDeletion', [
                'delete_confirmation' => ['required', 'in:DELETE'],
            ]);
        }

        $this->auditLogger->log($request, 'profile.deleted', $user, [
            'email' => $user->email,
            'role' => $user->role,
        ]);

        Auth::logout();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
