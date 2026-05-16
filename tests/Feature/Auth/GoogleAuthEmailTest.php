<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_google_login_rejects_when_database_email_was_changed(): void
    {
        $user = User::factory()->create([
            'email' => 'new@gmail.com',
            'auth_provider' => 'google',
            'google_id' => 'google-account-123',
            'email_verified_at' => null,
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-account-123');
        $socialiteUser->shouldReceive('getEmail')->andReturn('old@gmail.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);
        $socialiteUser->shouldReceive('getName')->andReturn('Google User');

        Socialite::shouldReceive('driver->user')->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame('new@gmail.com', $user->fresh()->email);
    }

    public function test_google_login_sends_unverified_user_to_verification(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'customer@gmail.com',
            'auth_provider' => 'google',
            'google_id' => 'google-account-456',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-account-456');
        $socialiteUser->shouldReceive('getEmail')->andReturn('customer@gmail.com');
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);
        $socialiteUser->shouldReceive('getName')->andReturn('Google Customer');

        Socialite::shouldReceive('driver->user')->andReturn($socialiteUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
    }
}
