<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTransactionsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_transactions_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('reports.index', ['tab' => 'transactions']));

        $response->assertOk();
        $response->assertSee('Payment history', false);
    }

    public function test_non_admin_cannot_view_transactions_page(): void
    {
        $receptionist = User::factory()->create(['role' => 'receptionist']);

        $response = $this->actingAs($receptionist)->get(route('reports.index', ['tab' => 'transactions']));

        $response->assertForbidden();
    }
}
