<?php

namespace Tests\Feature\Localization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_locale_in_session(): void
    {
        $response = $this
            ->from(route('login'))
            ->post(route('locale.switch'), [
                'locale' => 'am',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('locale', 'am');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ግባ');
    }

    public function test_authenticated_user_locale_is_persisted(): void
    {
        $user = User::factory()->create([
            'locale' => 'en',
        ]);

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('locale.switch'), [
                'locale' => 'am',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('locale', 'am');

        $this->assertSame('am', $user->fresh()->locale);
    }
}
