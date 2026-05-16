<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            DB::table('sessions')->insert([
                'id' => 'stale-session-id',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => base64_encode(serialize([])),
                'last_activity' => time(),
            ]);

            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $this->assertDatabaseMissing('sessions', ['id' => 'stale-session-id']);

            return true;
        });
    }

    public function test_password_reset_rejects_reusing_current_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => Hash::make('Password1!'),
            'password_set_at' => now(),
        ]);

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->from('/reset-password/'.$notification->token)->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ]);

            $response
                ->assertRedirect('/reset-password/'.$notification->token)
                ->assertSessionHasErrors('password');

            $this->assertTrue(Hash::check('Password1!', $user->refresh()->password));

            return true;
        });
    }

    public function test_password_reset_requires_a_strong_password(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->from('/reset-password/'.$notification->token)->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertRedirect('/reset-password/'.$notification->token)
                ->assertSessionHasErrors('password');

            return true;
        });
    }

    public function test_new_device_security_link_logs_out_user_and_redirects_to_reset_form(): void
    {
        $user = User::factory()->create();

        $url = URL::temporarySignedRoute('security.new-device.reset-password', now()->addMinutes(30), [
            'user' => $user->id,
        ]);

        $response = $this->actingAs($user)->get($url);

        $response->assertRedirectContains('/reset-password/');
        $this->assertGuest();
        $this->assertStringContainsString('email='.urlencode($user->email), (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'security.new_device_not_me_clicked',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
        ]);
    }
}
