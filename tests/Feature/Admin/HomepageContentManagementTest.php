<?php

namespace Tests\Feature\Admin;

use App\Models\SiteContent;
use App\Models\User;
use App\Support\WebsiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_website_content(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $base = WebsiteContent::defaults();
        $base['hero']['title'] = 'Custom hero';
        $base['services']['heading'] = 'Our services';
        $base['services']['cards'] = [
            [
                'icon' => 'build',
                'title' => 'Custom card',
                'bullets' => ['Line one', 'Line two'],
            ],
        ];
        $base['contact']['cards'] = [
            [
                'icon' => 'mail',
                'title' => 'Email',
                'body' => 'admin@example.com',
                'href' => 'mailto:admin@example.com',
            ],
        ];

        $response = $this
            ->actingAs($admin)
            ->put(route('admin.website.homepage.update'), $base);

        $response->assertRedirect(route('admin.website.homepage.edit'));
        $response->assertSessionHas('status', 'website-content-updated');

        $record = SiteContent::query()->where('key', WebsiteContent::KEY)->first();
        $this->assertNotNull($record);
        $this->assertSame('Custom hero', $record->payload['hero']['title'] ?? null);
        $this->assertSame('Custom card', $record->payload['services']['cards'][0]['title'] ?? null);
        $this->assertSame('admin@example.com', WebsiteContent::get()['contact']['cards'][0]['body']);
    }

    public function test_stored_cards_replace_defaults_without_merge_leak(): void
    {
        $payload = WebsiteContent::defaults();
        $payload['services']['cards'] = [
            ['icon' => 'build', 'title' => 'Only service card', 'bullets' => ['One line']],
        ];
        $payload['contact']['cards'] = [
            ['icon' => 'mail', 'title' => 'Email only', 'body' => 'a@b.com', 'href' => 'mailto:a@b.com'],
        ];

        WebsiteContent::put($payload);

        $loaded = WebsiteContent::get();

        $this->assertCount(1, $loaded['services']['cards']);
        $this->assertSame('Only service card', $loaded['services']['cards'][0]['title']);
        $this->assertCount(1, $loaded['contact']['cards']);
        $this->assertSame('Email only', $loaded['contact']['cards'][0]['title']);
    }
}
