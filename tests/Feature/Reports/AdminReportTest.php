<?php

namespace Tests\Feature\Reports;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_reports_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Reports');
    }

    public function test_receptionist_cannot_access_admin_reports_page(): void
    {
        $receptionist = User::factory()->create([
            'role' => 'receptionist',
        ]);

        $response = $this->actingAs($receptionist)->get(route('reports.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_export_reports_csv(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.export', [
            'period' => 'daily',
            'date' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Summary', $content);
        $this->assertStringContainsString('Requests Created', $content);
    }

    public function test_receptionist_cannot_export_reports_csv(): void
    {
        $receptionist = User::factory()->create([
            'role' => 'receptionist',
        ]);

        $response = $this->actingAs($receptionist)->get(route('reports.export', [
            'period' => 'daily',
            'date' => now()->toDateString(),
        ]));

        $response->assertForbidden();
    }
}
