<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $phone = env('ADMIN_PHONE', '+251911111111');
        $name = env('ADMIN_NAME', 'System Admin');
        $password = env('ADMIN_PASSWORD', 'ChangeMe123!');

        $admin = User::query()->where('email', $email)->first();

        if (! $admin) {
            // Keep seeding idempotent: reuse any existing admin account instead of inserting duplicates.
            $admin = User::query()->where('role', 'admin')->first();
        }

        if (! $admin) {
            $admin = new User();
        }

        $phoneOwner = User::query()
            ->where('phone', $phone)
            ->when($admin->exists, fn ($query) => $query->where('id', '!=', $admin->id))
            ->first();

        if ($phoneOwner) {
            // If phone is already taken by someone else, keep current admin phone to avoid unique-constraint failure.
            $phone = $admin->phone ?: $phone;
        }

        $admin->fill([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => $password,
        ]);

        $admin->save();
    }
}
