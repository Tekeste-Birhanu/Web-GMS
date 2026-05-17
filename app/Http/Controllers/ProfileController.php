<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\EmailVerificationOtpSender;
use App\Support\AuditLogger;
use App\Support\GoogleAuthIntent;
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
        private readonly EmailVerificationOtpSender $emailVerificationOtpSender,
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
        $validated = $request->validated();
        $emailIsChanging = $request->emailIsChanging();

        if ($emailIsChanging && $user->password_set_at === null && ! $user->mustConfirmEmailChangeWithGoogle()) {
            return Redirect::route('profile.edit')
                ->withErrors([
                    'email' => __('Set a password before changing your email, or contact an administrator.'),
                ]);
        }

        if ($emailIsChanging && $user->mustConfirmEmailChangeWithGoogle()) {
            $this->applyProfileFields($user, $validated, $request, applyEmail: false);
            $user->save();

            $request->session()->put([
                GoogleAuthIntent::SESSION_INTENT => GoogleAuthIntent::CONFIRM_EMAIL_CHANGE,
                GoogleAuthIntent::PENDING_EMAIL => $validated['email'],
                GoogleAuthIntent::PENDING_EMAIL_LOCALE => $validated['email_locale'],
            ]);

            return Redirect::route('profile.email.google-confirm')
                ->with('status', 'confirm-email-with-google');
        }

        $before = $this->profileAuditSnapshot($user);

        $this->applyProfileFields($user, $validated, $request, applyEmail: true);

        if ($emailIsChanging) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->auditLogger->log($request, 'profile.updated', $user, [
            'before' => $before,
            'after' => $this->profileAuditSnapshot($user),
        ]);

        if ($emailIsChanging) {
            $this->emailVerificationOtpSender->send($user->fresh());

            return Redirect::route('verification.notice')
                ->with('status', 'email-changed-verification-required');
        }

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

    /**
     * @param  array<string, mixed>  $validated
     */
    private function applyProfileFields(
        User $user,
        array $validated,
        Request $request,
        bool $applyEmail,
    ): void {
        if ($user->isCustomer() || $user->isAdmin()) {
            $validated['address'] = trim($validated['city']).', '.trim($validated['kebele']);
            unset($validated['city'], $validated['kebele']);

            $fillable = Arr::except($validated, ['profile_photo', 'remove_profile_photo', 'current_password']);

            if (! $applyEmail) {
                unset($fillable['email'], $fillable['email_locale']);
            }

            $user->fill($fillable);
        } else {
            $fields = ['phone', 'email_locale'];

            if ($applyEmail) {
                $fields[] = 'email';
            }

            $user->fill(Arr::only($validated, $fields));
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
    }

    /**
     * @return array<string, mixed>
     */
    private function profileAuditSnapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'email_locale' => $user->email_locale,
            'phone' => $user->phone,
            'address' => $user->address,
            'profile_photo_path' => $user->profile_photo_path,
        ];
    }
}
