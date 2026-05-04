<?php

namespace Tests\Feature\Auth;

use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class EmailVerificationOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_is_sent_when_user_requests_verification_code(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertSessionHas('status', 'verification-link-sent');

        $this->assertDatabaseHas('email_verification_otps', [
            'user_id' => $user->id,
        ]);

        Notification::assertSentTo($user, EmailVerificationOtpNotification::class);
    }

    public function test_user_must_wait_sixty_seconds_before_resending_verification_code(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        EmailVerificationOtp::query()->create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', '123456'),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('resend_available_in');
        Notification::assertNothingSent();
    }

    public function test_user_can_only_resend_five_verification_codes_per_hour(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->actingAs($user)->post(route('verification.send'));

            $response->assertSessionHas('status', 'verification-link-sent');

            $this->travel(61)->seconds();
        }

        $response = $this
            ->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('verification_warning');
        Notification::assertSentTo($user, EmailVerificationOtpNotification::class, 5);

        RateLimiter::clear('verification-otp-resend:'.$user->id);
    }

    public function test_user_can_verify_email_with_valid_otp(): void
    {
        $user = User::factory()->unverified()->create();

        $otp = '123456';

        EmailVerificationOtp::query()->create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', $otp),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('verification.otp.verify'), [
                'otp' => $otp,
            ]);

        $response->assertRedirect(route('service-requests.index', absolute: false).'?verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $user->id]);
    }

    public function test_user_cannot_verify_email_with_invalid_otp(): void
    {
        $user = User::factory()->unverified()->create();

        EmailVerificationOtp::query()->create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', '123456'),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.otp.verify'), [
                'otp' => '111111',
            ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
    }
}
