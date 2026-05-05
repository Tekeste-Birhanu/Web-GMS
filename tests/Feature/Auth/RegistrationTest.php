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
            'city' => 'Addis Ababa',
            'kebele' => 'Bole',
            'email' => 'test@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'address' => 'Addis Ababa, Bole',
        ]);
    }

    public function test_city_and_kebele_are_required_for_registration(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'phone' => '+251900000000',
            'city' => '',
            'kebele' => '',
            'email' => 'noaddress@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['city', 'kebele']);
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
            'city' => 'Addis Ababa',
            'kebele' => 'Piassa',
            'email' => 'new@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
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
            'city' => 'Adama',
            'kebele' => 'Kebele 05',
            'email' => 'normalized@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'normalized@example.com',
            'phone' => '+251912345678',
            'address' => 'Adama, Kebele 05',
        ]);
    }

    public function test_registration_requires_a_strong_password(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'phone' => '+251900000002',
            'city' => 'Addis Ababa',
            'kebele' => 'Bole',
            'email' => 'weak-password@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
