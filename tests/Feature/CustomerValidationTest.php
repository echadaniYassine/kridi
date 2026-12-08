<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_is_required_and_phone_must_be_digits(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->post(route('customers.store'), ['name' => '   ', 'phone' => 'abc'])
            ->assertSessionHasErrors(['name']);

        $this->actingAs($me)
            ->post(route('customers.store'), ['name' => 'Omar', 'phone' => '12'])
            ->assertSessionHasErrors(['phone']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_the_same_phone_cannot_be_used_twice_in_one_shop(): void
    {
        $me = User::factory()->create();
        Customer::factory()->for($me)->create(['phone' => '212612345678']);

        // typed differently, but it is the same number
        $this->actingAs($me)
            ->post(route('customers.store'), ['name' => 'Doublon', 'phone' => '+212 6 12 34 56 78'])
            ->assertSessionHasErrors('phone');
    }

    public function test_two_shops_can_have_the_same_customer_phone(): void
    {
        Customer::factory()->for(User::factory())->create(['phone' => '212612345678']);
        $me = User::factory()->create();

        $this->actingAs($me)
            ->post(route('customers.store'), ['name' => 'Fatima', 'phone' => '06 12 34 56 78'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('customers', 2);
    }

    public function test_a_customer_can_keep_their_own_phone_when_edited(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me)->create(['phone' => '212612345678']);

        $this->actingAs($me)
            ->put(route('customers.update', $customer), ['name' => 'Nouveau Nom', 'phone' => '0612345678'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nouveau Nom', $customer->fresh()->name);
    }

    public function test_deleting_a_customer_keeps_the_row(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me)->create();

        $this->actingAs($me)->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));

        $this->assertSoftDeleted($customer);
    }
}
