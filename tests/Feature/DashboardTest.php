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

    public function test_a_new_cashier_sees_the_charts(): void
    {
        $owner = User::factory()->create();
        $cashier = User::factory()->cashier()->for($owner->shop)->create();

        $this->actingAs($cashier)->get(route('dashboard'))->assertOk()->assertSee('data-area-chart', false);
    }

    public function test_cashier_without_reports_sees_only_their_own_recent_work(): void
    {
        $owner = User::factory()->create();
        $cashier = User::factory()->cashier()->for($owner->shop)->create();
        $customer = Customer::factory()->for($owner->shop)->create(['name' => 'Nadia B.']);
        Transaction::factory()->for($customer)->credit('750.00')->create(['created_by' => $owner->id]);
        Transaction::factory()->for($customer)->credit('120.00')->create(['created_by' => $cashier->id]);
        $cashier->forceFill(['permissions' => ['view_reports' => false]])->save();

        $this->actingAs($cashier)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Vos 8 dernières opérations')
            ->assertSee('120,00')
            ->assertDontSee('750,00')
            ->assertDontSee('870,00')
            ->assertDontSee('Taux de recouvrement')
            ->assertDontSee('data-area-chart', false);

        $cashier->forceFill(['permissions' => ['view_reports' => true]])->save();

        $this->actingAs($cashier->fresh())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Taux de recouvrement')
            ->assertSee('870,00');
    }
}
