<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_only_sees_their_own_customers(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        Customer::factory()->for($me->shop)->create(['name' => 'Mon Client']);
        Customer::factory()->for($other->shop)->create(['name' => 'Client Voisin']);

        $this->actingAs($me)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Mon Client')
            ->assertDontSee('Client Voisin');
    }

    public function test_owner_cannot_open_or_change_another_shops_customer(): void
    {
        $me = User::factory()->create();
        $theirs = Customer::factory()->create();

        $this->actingAs($me)->get(route('customers.show', $theirs))->assertNotFound();
        $this->actingAs($me)->get(route('customers.edit', $theirs))->assertNotFound();
        $this->actingAs($me)->put(route('customers.update', $theirs), ['first_name' => 'Hack', 'last_name' => 'X', 'phone' => '0612345678'])->assertNotFound();
        $this->actingAs($me)->delete(route('customers.destroy', $theirs))->assertNotFound();

        $this->assertDatabaseMissing('customers', ['first_name' => 'Hack', 'last_name' => 'X', 'phone' => '0612345678']);
        $this->assertNotSoftDeleted($theirs);
    }

    public function test_new_customer_gets_the_shop_id_and_a_normalized_phone(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->post(route('customers.store'), ['first_name' => 'Fatima', 'last_name' => 'Test', 'phone' => '06 12 34 56 78'])
            ->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'shop_id' => $me->shop_id,
            'name' => 'Fatima Test',
            'first_name' => 'Fatima',
            'phone' => '212612345678',
        ]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
    }
}
