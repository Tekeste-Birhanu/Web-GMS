<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\StaffAccountSetupNotification;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    private const STAFF_ROLES = [
        'admin',
        'receptionist',
        'chief_mechanic',
        'mechanic',
        'inventory_manager',
    ];

    public function index(Request $request): View
    {
        $staffSearch = trim((string) $request->query('staff_search', ''));
        $customerSearch = trim((string) $request->query('customer_search', ''));

        $staffUsers = User::query()
            ->where('role', '!=', 'customer')
            ->when($staffSearch !== '', function ($query) use ($staffSearch) {
                $query->where(function ($subQuery) use ($staffSearch) {
                    $subQuery
                        ->where('name', 'like', '%'.$staffSearch.'%')
                        ->orWhere('email', 'like', '%'.$staffSearch.'%')
                        ->orWhere('phone', 'like', '%'.$staffSearch.'%')
                        ->orWhere('address', 'like', '%'.$staffSearch.'%')
                        ->orWhere('role', 'like', '%'.$staffSearch.'%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate(12, ['*'], 'staff_page');

        $customers = User::query()
            ->where('role', 'customer')
            ->when($customerSearch !== '', function ($query) use ($customerSearch) {
                $query->where(function ($subQuery) use ($customerSearch) {
                    $subQuery
                        ->where('name', 'like', '%'.$customerSearch.'%')
                        ->orWhere('email', 'like', '%'.$customerSearch.'%')
                        ->orWhere('phone', 'like', '%'.$customerSearch.'%')
                        ->orWhere('address', 'like', '%'.$customerSearch.'%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate(12, ['*'], 'customer_page');

        $staffUsers->appends([
            'staff_search' => $staffSearch,
            'customer_search' => $customerSearch,
        ]);

        $customers->appends([
            'staff_search' => $staffSearch,
            'customer_search' => $customerSearch,
        ]);

        return view('admin.users.index', [
            'staffUsers' => $staffUsers,
            'customers' => $customers,
            'staffSearch' => $staffSearch,
            'customerSearch' => $customerSearch,
        ]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user,
        ]);
    }

    public function print(Request $request, User $user): View
    {
        $this->auditLogger->log($request, 'user.details_printed', $user, [
            'printed_user_id' => $user->id,
            'printed_user_email' => $user->email,
        ]);

        return view('admin.users.print', [
            'user' => $user,
            'printedBy' => $request->user(),
            'printedAt' => now(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => self::STAFF_ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => $this->normalizePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'regex:/^\+251[79]\d{8}$/', Rule::unique(User::class)],
            'address' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::STAFF_ROLES)],
            'profile_photo' => ['required', 'image', 'mimetypes:image/jpeg,image/jpg,image/png,image/webp', 'max:5120'],
        ]);

        $createdUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'role' => $validated['role'],
            'is_active' => true,
            'password' => Str::random(32),
            'password_set_at' => null,
            'profile_photo_path' => $request->file('profile_photo')->store('profile-photos', 'public'),
        ]);

        $token = Password::broker()->createToken($createdUser);
        $createdUser->notify(new StaffAccountSetupNotification($token));

        $this->auditLogger->log($request, 'user.created', $createdUser, [
            'role' => $createdUser->role,
            'email' => $createdUser->email,
            'phone' => $createdUser->phone,
            'setup_email_sent' => true,
        ]);

        return redirect()->route('admin.users.index')->with('status', 'user-created');
    }

    public function edit(User $user): View
    {
        if ($user->role === 'customer') {
            abort(403);
        }

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => self::STAFF_ROLES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'customer') {
            abort(403);
        }

        $request->merge([
            'phone' => $this->normalizePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'phone' => [
                'required',
                'regex:/^\+251[79]\d{8}$/',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'address' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::STAFF_ROLES)],
            'profile_photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/jpg,image/png,image/webp', 'max:5120'],
        ]);

        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'role' => $user->role,
            'profile_photo_path' => $user->profile_photo_path,
        ];

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $validated['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        unset($validated['profile_photo']);

        if (strcasecmp((string) $validated['email'], (string) $user->email) !== 0) {
            $validated['email_verified_at'] = null;
        }

        $user->update($validated);

        $this->auditLogger->log($request, 'user.updated', $user, [
            'before' => $oldData,
            'after' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'role' => $user->role,
                'profile_photo_path' => $user->profile_photo_path,
            ],
        ]);

        return redirect()->route('admin.users.index')->with('status', 'user-updated');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()->route('admin.users.index')
                ->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $this->auditLogger->log($request, 'user.status_toggled', $user, [
            'is_active' => $user->is_active,
        ]);

        return redirect()->route('admin.users.index')->with('status', 'user-status-updated');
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
}
