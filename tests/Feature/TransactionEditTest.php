<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_an_operation_changes_the_balance(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        $credit = Transaction::factory()->for($customer)->credit('100.00')->create(['occurred_at' => now()->subDays(2)->setTime(9, 30)]);

        $this->actingAs($me)
            ->put(route('transactions.update', $credit), [
                'type' => 'credit',
                'amount' => '80',
                'date' => $credit->occurred_at->format('Y-m-d'),
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->assertSame('80.00', $customer->balance());
        // same day kept, so the original time is kept too
        $this->assertSame('09:30', $credit->fresh()->occurred_at->format('H:i'));
    }

    public function test_switching_credit_to_payment_flips_the_effect(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($customer)->credit('200.00')->create();
        $wrong = Transaction::factory()->for($customer)->credit('50.00')->create();

        $this->actingAs($me)->put(route('transactions.update', $wrong), [
            'type' => 'payment',
            'amount' => '50',
            'date' => now()->format('Y-m-d'),
        ]);

        $this->assertSame('150.00', $customer->balance());
    }

    public function test_deleting_an_operation_keeps_the_row_but_removes_it_from_the_balance(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($customer)->credit('100.00')->create();
        $mistake = Transaction::factory()->for($customer)->credit('40.00')->create();

        $this->actingAs($me)->delete(route('transactions.destroy', $mistake))->assertRedirect(route('customers.show', $customer));

        $this->assertSoftDeleted($mistake);
        $this->assertSame('100.00', $customer->balance());
    }

    public function test_an_overpayment_is_refused_no_advance(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($customer)->credit('30.00')->create(['occurred_at' => now()->subHour()]);

        $this->actingAs($me)->post(route('customers.transactions.store', $customer), [
            'type' => 'payment', 'amount' => '50', 'date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->assertSame('30.00', $customer->balance());
    }
}
