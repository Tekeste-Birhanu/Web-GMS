<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'phone' => '+251911223344',
                'city' => 'Addis Ababa',
                'kebele' => 'Bole',
                'email' => 'test@example.com',
                'email_locale' => 'en',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('+251911223344', $user->phone);
        $this->assertSame('Addis Ababa, Bole', $user->address);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('en', $user->email_locale);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'phone' => $user->phone,
                'city' => 'Hawassa',
                'kebele' => 'Tabor',
                'email' => $user->email,
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_profile_phone_must_be_unique(): void
    {
        $user = User::factory()->create([
            'phone' => '+251900000010',
        ]);

        $anotherUser = User::factory()->create([
            'phone' => '+251900000011',
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Test User',
                'phone' => $anotherUser->phone,
                'city' => 'Hawassa',
                'kebele' => 'Tabour',
                'email' => $user->email,
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasErrors('phone')
            ->assertRedirect('/profile');
    }

    public function test_profile_update_normalizes_local_phone_format(): void
    {
        $user = User::factory()->create([
            'phone' => '+251900000012',
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'phone' => '0911234567',
                'city' => 'Adama',
                'kebele' => 'Kebele 04',
                'email' => $user->email,
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('+251911234567', $user->refresh()->phone);
    }

    public function test_user_can_upload_and_remove_profile_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $uploadResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => $user->phone,
                'city' => 'Hawassa',
                'kebele' => 'Hayek Dar',
                'email' => $user->email,
                'email_locale' => 'en',
                'profile_photo' => UploadedFile::fake()->createWithContent(
                    'avatar.jpg',
                    base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wCEAAkGBxAQEhAQEA8QDw8QDw8PDw8PDw8QDxAQFREWFhURFRUYHSggGBolGxUVITEhJSorLi4uFx8zODMtNygtLisBCgoKDQ0NDg0NDisZFRkrKy0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLf/AABEIAAEAAQMBIgACEQEDEQH/xAAXAAEAAwAAAAAAAAAAAAAAAAAAAQID/8QAFhABAQEAAAAAAAAAAAAAAAAAAQAC/9oADAMBAAIQAxAAAAHjAAH/xAAYEAADAQEAAAAAAAAAAAAAAAAAAREhMf/aAAgBAQABBQKpr//EABQRAQAAAAAAAAAAAAAAAAAAABD/2gAIAQMBAT8BP//EABQRAQAAAAAAAAAAAAAAAAAAABD/2gAIAQIBAT8BP//EABYQAQEBAAAAAAAAAAAAAAAAAAARIf/aAAgBAQAGPwKX/8QAGhABAQADAQEAAAAAAAAAAAAAAREAITFBUf/aAAgBAQABPyHBVDXfGhd6g3//2gAMAwEAAgADAAAAED//xAAUEQEAAAAAAAAAAAAAAAAAAAAQ/9oACAEDAQE/EH//xAAUEQEAAAAAAAAAAAAAAAAAAAAQ/9oACAECAQE/EH//xAAXEAEBAQEAAAAAAAAAAAAAAAABEQAh/9oACAEBAAE/EGq3h0dVbA5f/9k=')
                ),
            ]);

        $uploadResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $photoPath = $user->refresh()->profile_photo_path;
        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);

        $user = $user->fresh();

        $removeResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => $user->phone,
                'city' => 'Hawassa',
                'kebele' => 'Hayek Dar',
                'email' => $user->email,
                'email_locale' => 'en',
                'remove_profile_photo' => '1',
            ]);

        $removeResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNull($user->refresh()->profile_photo_path);
    }

    public function test_user_can_set_email_language_preference_separately_from_site_locale(): void
    {
        $user = User::factory()->create([
            'locale' => 'en',
            'email_locale' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'phone' => $user->phone,
                'city' => 'Hawassa',
                'kebele' => 'Tabor',
                'email' => $user->email,
                'email_locale' => 'am',
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('am', $user->email_locale);
        $this->assertSame('en', $user->locale);
        $this->assertSame('am', $user->preferredEmailLocale());
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_non_admin_staff_profile_does_not_show_address(): void
    {
        $staff = User::factory()->create([
            'role' => 'receptionist',
            'address' => 'Addis Ababa, Bole',
        ]);

        $response = $this->actingAs($staff)->get('/profile');

        $response
            ->assertOk()
            ->assertDontSee('Addis Ababa, Bole', false)
            ->assertDontSee(__('Address'), false);
    }

    public function test_admin_profile_shows_editable_name_and_address(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'System Admin',
            'address' => 'Hawassa, Tabor',
            'phone' => '+251900000099',
        ]);

        $response = $this->actingAs($admin)->get('/profile');

        $response
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="kebele"', false)
            ->assertSee('value="Hawassa"', false)
            ->assertSee('value="Tabor"', false)
            ->assertDontSee(__('Edit name and address in user management'), false);
    }

    public function test_admin_can_update_name_and_address_on_profile(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'System Admin',
            'address' => 'Hawassa, Tabor',
            'phone' => '+251900000099',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch('/profile', [
                'name' => 'Updated Admin',
                'phone' => '+251911223355',
                'city' => 'Addis Ababa',
                'kebele' => 'Bole',
                'email' => $admin->email,
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $admin->refresh();

        $this->assertSame('Updated Admin', $admin->name);
        $this->assertSame('Addis Ababa, Bole', $admin->address);
        $this->assertSame('+251911223355', $admin->phone);
    }

    public function test_staff_profile_cannot_change_name_or_address(): void
    {
        $staff = User::factory()->create([
            'role' => 'receptionist',
            'name' => 'Official Name',
            'address' => 'Addis Ababa, Bole',
            'phone' => '+251900000020',
        ]);

        $originalEmail = $staff->email;

        $response = $this
            ->actingAs($staff)
            ->patch('/profile', [
                'phone' => '+251911223355',
                'email' => $originalEmail,
                'email_locale' => 'am',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $staff->refresh();

        $this->assertSame('Official Name', $staff->name);
        $this->assertSame('Addis Ababa, Bole', $staff->address);
        $this->assertSame('+251911223355', $staff->phone);
        $this->assertSame($originalEmail, $staff->email);
        $this->assertSame('am', $staff->email_locale);
    }

    public function test_staff_profile_rejects_tampered_name_or_address_fields(): void
    {
        $staff = User::factory()->create([
            'role' => 'mechanic',
            'name' => 'Mechanic One',
            'address' => 'Adama, Kebele 01',
        ]);

        $response = $this
            ->actingAs($staff)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Hacked Name',
                'phone' => $staff->phone,
                'city' => 'Hawassa',
                'kebele' => 'Tabor',
                'email' => $staff->email,
                'email_locale' => 'en',
            ]);

        $response
            ->assertSessionHasErrors(['name', 'city', 'kebele'])
            ->assertRedirect('/profile');
    }

    public function test_non_customer_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this
            ->actingAs($admin)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'any-value',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'account')
            ->assertRedirect('/profile');

        $this->assertNotNull($admin->fresh());
    }
}
