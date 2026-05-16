<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create([
            'password_set_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'password',
                'password' => 'New-password1!',
                'password_confirmation' => 'New-password1!',
            ]);

        $response
            ->assertOk()
            ->assertJson([
                'status' => 'password-updated',
            ]);

        $this->assertTrue(Hash::check('New-password1!', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create([
            'password_set_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['current_password']);
    }

    public function test_password_update_deletes_other_database_sessions_for_user(): void
    {
        $user = User::factory()->create([
            'password_set_at' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'other-session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode(serialize([])),
            'last_activity' => time(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'password',
                'password' => 'New-password1!',
                'password_confirmation' => 'New-password1!',
            ]);

        $response->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-id']);
    }

    public function test_password_update_requires_a_strong_password(): void
    {
        $user = User::factory()->create([
            'password_set_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_password_update_rejects_reusing_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password1!'),
            'password_set_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'Password1!',
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('Password1!', $user->refresh()->password));
    }

    public function test_password_update_json_error_includes_different_password_message(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password1!'),
            'password_set_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'Password1!',
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ]);

        $response->assertUnprocessable();

        $this->assertStringContainsString(
            'The new password must be different from your current password.',
            collect($response->json('errors.password'))->first() ?? ''
        );
    }

    public function test_admin_password_update_requires_a_strong_password(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'password_set_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson('/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }
}
