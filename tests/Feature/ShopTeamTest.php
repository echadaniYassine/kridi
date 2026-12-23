<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_the_shop_and_its_owner(): void
    {
        $this->post(route('register'), [
            'name' => 'Yassine',
            'shop_name' => 'Pharmacie Test',
            'business_type' => 'pharmacy',
            'email' => 'owner@example.test',
            'password' => 'Kridi-Test-2026',
            'password_confirmation' => 'Kridi-Test-2026',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertSame(Role::Owner, $user->role);
        $this->assertSame('Pharmacie Test', $user->shop->name);
        $this->assertSame('Pharmacie Test', $user->shop_name);
    }

    public function test_owner_and_cashier_of_one_shop_see_the_same_customers(): void
    {
        $shop = Shop::factory()->create();
        $owner = User::factory()->for($shop)->create();
        $cashier = User::factory()->for($shop)->cashier()->create();
        $customer = Customer::factory()->for($shop)->create(['name' => 'Client Partagé']);
        Customer::factory()->create(['name' => 'Client Ailleurs']);

        foreach ([$owner, $cashier] as $user) {
            $this->actingAs($user)
                ->get(route('customers.index'))
                ->assertOk()
                ->assertSee('Client Partagé')
                ->assertDontSee('Client Ailleurs');

            $this->actingAs($user)->get(route('customers.show', $customer))->assertOk();
        }
    }

    public function test_a_transaction_remembers_who_typed_it_and_its_shop(): void
    {
        $shop = Shop::factory()->create();
        $cashier = User::factory()->for($shop)->cashier()->create();
        $customer = Customer::factory()->for($shop)->create();

        $this->actingAs($cashier)
            ->post(route('customers.transactions.store', $customer), [
                'type' => 'credit',
                'amount' => '45,50',
                'date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'customer_id' => $customer->id,
            'shop_id' => $shop->id,
            'created_by' => $cashier->id,
            'amount' => '45.50',
        ]);
    }

    public function test_shop_and_role_cannot_be_mass_assigned(): void
    {
        $user = new User(['name' => 'X', 'shop_id' => 999, 'role' => 'owner']);

        $this->assertNull($user->shop_id);
        $this->assertNull($user->getAttributes()['role'] ?? null);
    }
}
