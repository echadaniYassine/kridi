<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_is_credits_minus_payments_and_ignores_deleted_rows(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();

        Transaction::factory()->for($customer)->credit('100.10')->create();
        Transaction::factory()->for($customer)->credit('0.20')->create();
        Transaction::factory()->for($customer)->payment('50.00')->create();
        Transaction::factory()->for($customer)->credit('999.00')->create()->delete();

        $this->actingAs($me);

        $this->assertSame('50.30', $customer->balance());
    }

    public function test_owner_can_record_a_credit_with_a_comma_amount(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();

        $this->actingAs($me)
            ->post(route('customers.transactions.store', $customer), [
                'type' => 'credit',
                'amount' => '1 250,50',
                'date' => now()->format('Y-m-d'),
                'note' => 'Lait, pain',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->assertDatabaseHas('transactions', [
            'customer_id' => $customer->id,
            'shop_id' => $me->shop_id,
            'type' => 'credit',
            'amount' => '1250.50',
        ]);
    }

    public function test_invalid_amounts_and_future_dates_are_rejected(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        $url = route('customers.transactions.store', $customer);
        $today = now()->format('Y-m-d');

        $this->actingAs($me);
        $this->post($url, ['type' => 'credit', 'amount' => '0', 'date' => $today])->assertSessionHasErrors('amount');
        $this->post($url, ['type' => 'credit', 'amount' => '-5', 'date' => $today])->assertSessionHasErrors('amount');
        $this->post($url, ['type' => 'credit', 'amount' => '10.555', 'date' => $today])->assertSessionHasErrors('amount');
        $this->post($url, ['type' => 'gift', 'amount' => '10', 'date' => $today])->assertSessionHasErrors('type');
        $this->post($url, ['type' => 'credit', 'amount' => '10', 'date' => now()->addDay()->format('Y-m-d')])->assertSessionHasErrors('date');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_owner_cannot_touch_another_shops_customer_or_transaction(): void
    {
        $me = User::factory()->create();
        $theirCustomer = Customer::factory()->create();
        $theirTransaction = Transaction::factory()->for($theirCustomer)->create();

        $this->actingAs($me);
        $this->post(route('customers.transactions.store', $theirCustomer), [
            'type' => 'payment', 'amount' => '10', 'date' => now()->format('Y-m-d'),
        ])->assertNotFound();
        $this->get(route('transactions.edit', $theirTransaction))->assertNotFound();
        $this->delete(route('transactions.destroy', $theirTransaction))->assertNotFound();

        $this->assertNotSoftDeleted($theirTransaction);
        $this->assertDatabaseCount('transactions', 1);
    }
}
