<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_are_sorted_by_who_owes_the_most(): void
    {
        $me = User::factory()->create();
        $small = Customer::factory()->for($me->shop)->create(['name' => 'Petit Dette']);
        $big = Customer::factory()->for($me->shop)->create(['name' => 'Grosse Dette']);
        $paid = Customer::factory()->for($me->shop)->create(['name' => 'Tout Payé']);

        Transaction::factory()->for($small)->credit('40.00')->create();
        Transaction::factory()->for($big)->credit('500.00')->create();
        Transaction::factory()->for($big)->payment('100.00')->create();
        Transaction::factory()->for($paid)->credit('80.00')->create();
        Transaction::factory()->for($paid)->payment('80.00')->create();

        $this->actingAs($me)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSeeInOrder(['Grosse Dette', 'Petit Dette', 'Tout Payé']);
    }

    public function test_dashboard_totals_only_count_this_shops_debtors(): void
    {
        $me = User::factory()->create();
        $a = Customer::factory()->for($me->shop)->create();
        $b = Customer::factory()->for($me->shop)->create();
        $settled = Customer::factory()->for($me->shop)->create();
        $neighbour = Customer::factory()->create();

        Transaction::factory()->for($a)->credit('100.50')->create();
        Transaction::factory()->for($b)->credit('200.00')->create();
        Transaction::factory()->for($b)->payment('50.00')->create();
        Transaction::factory()->for($settled)->credit('30.00')->create();
        Transaction::factory()->for($settled)->payment('30.00')->create();
        Transaction::factory()->for($neighbour)->credit('9999.00')->create();

        $response = $this->actingAs($me)->get(route('dashboard'))->assertOk();

        $this->assertSame(2, $response->viewData('debtors'));
        $this->assertEquals(250.50, (float) $response->viewData('total'));
    }
}
