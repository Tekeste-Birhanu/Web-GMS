<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'phone' => '+251900000000',
            'address' => 'Addis Ababa, Bole',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'address' => 'Addis Ababa, Bole',
        ]);
    }

    public function test_address_is_required_for_registration(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'phone' => '+251900000000',
            'address' => '',
            'email' => 'noaddress@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('address');
        $this->assertGuest();
    }

    public function test_users_cannot_register_with_duplicate_phone(): void
    {
        User::factory()->create([
            'phone' => '+251900000001',
            'email' => 'existing@example.com',
        ]);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Another User',
            'phone' => '0900000001',
            'address' => 'Addis Ababa',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_registration_normalizes_local_phone_format(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'phone' => '0912345678',
            'address' => 'Adama',
            'email' => 'normalized@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'normalized@example.com',
            'phone' => '+251912345678',
            'address' => 'Adama',
        ]);
    }
}
