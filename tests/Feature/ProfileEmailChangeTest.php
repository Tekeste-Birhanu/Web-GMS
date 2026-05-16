<?php

namespace Tests\Feature;

use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileEmailChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_change_requires_current_password(): void
    {
        $user = User::factory()->create([
            'email' => 'old@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => $user->phone,
                'city' => 'Addis Ababa',
                'kebele' => 'Bole',
                'email' => 'new@example.com',
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_email_change_with_password_redirects_to_verification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'old@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => $user->phone,
                'city' => 'Hawassa',
                'kebele' => 'Tabor',
                'email' => 'new@example.com',
                'email_locale' => 'en',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'email-changed-verification-required');

        $user->refresh();

        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull(EmailVerificationOtp::query()->where('user_id', $user->id)->first());
    }

    public function test_phone_only_profile_update_does_not_require_password(): void
    {
        $user = User::factory()->create([
            'phone' => '+251911223344',
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => '+251922334455',
                'city' => 'Adama',
                'kebele' => 'Kebele 04',
                'email' => $user->email,
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('+251922334455', $user->fresh()->phone);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_unverified_user_cannot_access_profile(): void
    {
        $user = User::factory()->unverified()->create();

        $this
            ->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_unverified_user_can_login_with_phone_and_is_sent_to_verification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'email' => 'staff@example.com',
            'phone' => '+251911223344',
        ]);

        $response = $this->post('/login', [
            'email' => '+251911223344',
            'password' => 'password',
        ]);

        $response
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_old_email_fails_after_email_was_changed(): void
    {
        $user = User::factory()->create([
            'email' => 'new@example.com',
            'email_verified_at' => null,
        ]);

        $this->post('/login', [
            'email' => 'old@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_google_user_email_change_starts_google_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'google.user@gmail.com',
            'auth_provider' => 'google',
            'google_id' => 'google-account-123',
            'password_set_at' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => $user->phone,
                'city' => 'Addis Ababa',
                'kebele' => 'Bole',
                'email' => 'new.google.user@gmail.com',
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.email.google-confirm'));

        $this->assertSame('google.user@gmail.com', $user->fresh()->email);
        $this->assertEquals('new.google.user@gmail.com', session('pending_email_change'));
    }

    public function test_staff_without_password_cannot_change_email(): void
    {
        $staff = User::factory()->create([
            'role' => 'inventory_manager',
            'email' => 'inventory@example.com',
            'password_set_at' => null,
            'auth_provider' => null,
            'google_id' => null,
        ]);

        $response = $this
            ->actingAs($staff)
            ->from('/profile')
            ->patch('/profile', [
                'phone' => $staff->phone,
                'email' => 'new-inventory@example.com',
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasErrors('email')
            ->assertRedirect('/profile');

        $this->assertSame('inventory@example.com', $staff->fresh()->email);
    }
}
