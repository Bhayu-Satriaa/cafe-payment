<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_access_dashboard(): void
    {
        // Create a cashier user
        $cashier = User::create([
            'name' => 'Cashier Test',
            'email' => 'cashier@example.com',
            'password' => bcrypt('password'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        $response = $this->actingAs($cashier)->get('/cashier/dashboard');

        $response->assertStatus(200);
    }
}
