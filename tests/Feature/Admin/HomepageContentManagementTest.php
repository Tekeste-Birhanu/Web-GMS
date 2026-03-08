<?php

namespace Tests\Feature\Admin;

use App\Models\SiteContent;
use App\Models\User;
use App\Support\HomepageContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_homepage_content(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $payload = HomepageContent::defaults();
        $payload['brand_name'] = 'Demo Garage';
        $payload['hero_title'] = 'Custom Hero Headline';
        $payload['panel_title'] = 'Custom Panel Title';

        $response = $this
            ->actingAs($admin)
            ->put(route('admin.website.homepage.update'), $payload);

        $response->assertRedirect(route('admin.website.homepage.edit'));
        $response->assertSessionHas('status', 'homepage-content-updated');

        $record = SiteContent::query()->where('key', HomepageContent::KEY)->first();
        $this->assertNotNull($record);
        $this->assertSame('Demo Garage', $record->payload['brand_name'] ?? null);
        $this->assertSame('Custom Hero Headline', HomepageContent::get()['hero_title']);
        $this->assertSame('Custom Panel Title', HomepageContent::get()['panel_title']);
    }
}
