<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_totals_recovery_and_chart_for_this_shop_only(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->for($user->shop)->create(['name' => 'Nadia B.']);
        Transaction::factory()->for($customer)->credit('400.00')->create(['occurred_at' => now()->subDay()]);
        Transaction::factory()->for($customer)->payment('100.00')->create(['occurred_at' => now()]);

        $other = Customer::factory()->create(['name' => 'Client Voisin']);
        Transaction::factory()->for($other)->credit('9999.00')->create();

        $this->actingAs($user)->get(route('dashboard', ['range' => 7]))
            ->assertOk()
            ->assertSee('300,00')      // total owed
            ->assertSee('25')          // 100 / 400 recovered
            ->assertSee('data-area-chart', false)
            ->assertSee('Nadia B.')
            ->assertDontSee('Client Voisin')
            ->assertDontSee('9 999,00');
    }

    public function test_an_unknown_range_falls_back_to_30_days(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard', ['range' => 5000]))
            ->assertOk()
            ->assertSee('30 derniers jours');
    }
}
