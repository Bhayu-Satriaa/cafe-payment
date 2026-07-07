<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_access_dashboard(): void
    {
        // Create an owner user
        $owner = User::create([
            'name' => 'Owner Test',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        // Create a table (since todayOrders view with('table') is loaded)
        $table = Table::create([
            'code' => 'T1',
            'name' => 'Table 1',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get('/owner/dashboard');

        $response->assertStatus(200);
        $response->assertViewHasAll([
            'todayRevenue',
            'weekRevenue',
            'monthRevenue',
            'dailyRevenue',
            'paymentStats',
            'todayOrders',
        ]);
    }
}
