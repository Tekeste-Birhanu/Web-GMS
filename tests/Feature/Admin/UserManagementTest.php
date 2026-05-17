<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Notifications\StaffAccountSetupNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_staff_management_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.users.index'));

        $response->assertOk();
    }

    public function test_non_admin_cannot_access_staff_management_page(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_create_staff_member(): void
    {
        Notification::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Front Desk',
                'email' => 'frontdesk@example.com',
                'phone' => '0911234567',
                'address' => 'Addis Ababa, Mexico',
                'role' => 'receptionist',
                'profile_photo' => UploadedFile::fake()->create('staff.jpg', 120, 'image/jpeg'),
            ]);

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'frontdesk@example.com',
            'phone' => '+251911234567',
            'address' => 'Addis Ababa, Mexico',
            'role' => 'receptionist',
            'is_active' => 1,
        ]);

        $createdUser = User::where('email', 'frontdesk@example.com')->firstOrFail();

        Notification::assertSentTo($createdUser, StaffAccountSetupNotification::class);
    }

    public function test_admin_can_update_staff_member(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'role' => 'mechanic',
            'phone' => '+251900000123',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.users.update', $staff), [
                'name' => 'Updated Mechanic',
                'email' => $staff->email,
                'phone' => '0919000000',
                'address' => 'Adama, Kebele 04',
                'role' => 'chief_mechanic',
            ]);

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Updated Mechanic',
            'phone' => '+251919000000',
            'address' => 'Adama, Kebele 04',
            'role' => 'chief_mechanic',
        ]);
    }

    public function test_admin_can_update_own_name_and_address(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'System Admin',
            'address' => 'Addis Ababa, Bole',
            'phone' => '+251900000100',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'name' => 'Updated Admin',
                'email' => $admin->email,
                'phone' => '0919000100',
                'address' => 'Hawassa, Tabor',
                'role' => 'admin',
            ]);

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Updated Admin',
            'phone' => '+251919000100',
            'address' => 'Hawassa, Tabor',
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_edit_customer_credentials(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $editResponse = $this
            ->actingAs($admin)
            ->get(route('admin.users.edit', $customer));

        $editResponse->assertForbidden();

        $updateResponse = $this
            ->actingAs($admin)
            ->patch(route('admin.users.update', $customer), [
                'name' => 'Attempted Update',
                'email' => $customer->email,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'role' => 'customer',
            ]);

        $updateResponse->assertForbidden();
    }

    public function test_admin_can_deactivate_staff_member_and_deactivated_user_cannot_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'role' => 'inventory_manager',
            'email' => 'inventory@example.com',
            'password' => 'password',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $staff));

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'is_active' => 0,
        ]);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'inventory@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }
}


