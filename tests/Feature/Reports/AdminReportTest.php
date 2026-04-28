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

}
