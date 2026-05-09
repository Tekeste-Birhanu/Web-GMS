<?php

namespace Tests\Feature\Auth;

use App\Models\LoginDevice;
use App\Models\User;
use App\Notifications\NewDeviceLoginNotification;
use App\Support\NotifiableMailLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_email_on_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('service-requests.index', absolute: false));
    }

    public function test_users_can_authenticate_using_phone_on_the_login_screen(): void
    {
        $user = User::factory()->create([
            'phone' => '+251911223344',
        ]);

        $response = $this->post('/login', [
            'email' => '0911223344',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('service-requests.index', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login', ['logged_out' => 1]));
    }

    public function test_verified_user_receives_new_device_notification_on_first_login(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ], [
            'HTTP_USER_AGENT' => 'GMS-TestBrowser/1.0',
        ]);

        Notification::assertSentTo($user, NewDeviceLoginNotification::class);
        $this->assertSame(1, LoginDevice::query()->where('user_id', $user->id)->count());
    }

    public function test_repeat_login_from_same_browser_does_not_send_new_device_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $server = ['HTTP_USER_AGENT' => 'GMS-TestBrowser/1.0'];

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ], $server);

        Notification::assertSentTo($user, NewDeviceLoginNotification::class);

        $this->post('/logout');
        Notification::fake();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ], $server);

        Notification::assertNotSentTo($user, NewDeviceLoginNotification::class);
        $this->assertSame(1, LoginDevice::query()->where('user_id', $user->id)->count());
    }

    public function test_unverified_user_does_not_receive_new_device_notification_but_device_is_recorded(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ], [
            'HTTP_USER_AGENT' => 'GMS-TestBrowser/2.0',
        ]);

        Notification::assertNotSentTo($user, NewDeviceLoginNotification::class);
        $this->assertSame(1, LoginDevice::query()->where('user_id', $user->id)->count());
    }

    public function test_new_device_notification_uses_email_language_preference_for_amharic(): void
    {
        $user = User::factory()->create([
            'email_locale' => 'am',
        ]);

        $subject = NotifiableMailLocale::using($user, fn () => __('New sign-in to your account'));

        $this->assertSame('ወደ መለያዎ አዲስ መግባት', $subject);
    }
}
