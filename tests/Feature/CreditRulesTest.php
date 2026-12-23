<?php

namespace Tests\Feature;

use App\Enums\PaymentTerm;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use App\Support\CreditStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CreditRulesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->shop = Shop::factory()->create(['default_payment_term' => '30']);
        $this->owner = User::factory()->for($this->shop)->create();
        $this->actingAs($this->owner);
    }

    private function customer(array $attributes = []): Customer
    {
        return Customer::factory()->for($this->shop)->create($attributes);
    }

    private function creditOf(Customer $customer): Customer
    {
        return CreditStatus::forOne(Customer::query()->withBalance()->findOrFail($customer->id));
    }

    public function test_payments_clear_the_oldest_credits_first(): void
    {
        $customer = $this->customer();
        Transaction::factory()->for($customer)->credit('100.00')->create(['occurred_at' => '2026-10-01 12:00']);
        Transaction::factory()->for($customer)->credit('50.00')->create(['occurred_at' => '2026-12-10 12:00']);
        Transaction::factory()->for($customer)->payment('100.00')->create(['occurred_at' => '2026-12-15 12:00']);

        // the October credit is paid; only the December one is left: due Jan 9, not late
        $customer = $this->creditOf($customer);
        $this->assertSame('ok', $customer->credit_status);
        $this->assertSame('2027-01-09', $customer->due_at->toDateString());
    }

    public function test_late_customer_shows_days_late(): void
    {
        $customer = $this->customer(['payment_term' => PaymentTerm::Days15]);
        Transaction::factory()->for($customer)->credit('80.00')->create(['occurred_at' => '2026-11-28 12:00']);

        $customer = $this->creditOf($customer);
        $this->assertSame('late', $customer->credit_status);
        $this->assertSame(10, $customer->days_late); // due Dec 13

        $this->get(route('customers.show', $customer))->assertSee('En retard de 10 j');
        $this->get(route('customers.index', ['status' => 'late']))->assertSee($customer->name);
        $this->get(route('dashboard'))->assertSee('80,00 DH en retard');
    }

    public function test_end_of_month_term_and_due_soon(): void
    {
        $customer = $this->customer(['payment_term' => PaymentTerm::EndOfMonth]);
        Transaction::factory()->for($customer)->credit('40.00')->create(['occurred_at' => '2026-11-20 12:00']);
        $this->assertSame('late', $this->creditOf($customer)->credit_status); // due Nov 30

        $soon = $this->customer(['payment_term' => PaymentTerm::Days7]);
        Transaction::factory()->for($soon)->credit('40.00')->create(['occurred_at' => '2026-12-18 12:00']);
        $this->assertSame('due', $this->creditOf($soon)->credit_status); // due Dec 25
    }

    public function test_settled_customer_has_no_due_date(): void
    {
        $customer = $this->customer();
        Transaction::factory()->for($customer)->credit('40.00')->create(['occurred_at' => '2026-01-01 12:00']);
        Transaction::factory()->for($customer)->payment('40.00')->create(['occurred_at' => '2026-02-01 12:00']);

        $customer = $this->creditOf($customer);
        $this->assertSame('settled', $customer->credit_status);
        $this->assertNull($customer->due_at);
    }

    public function test_cashier_is_stopped_at_the_credit_limit(): void
    {
        $customer = $this->customer(['credit_limit' => '500.00']);
        Transaction::factory()->for($customer)->credit('450.00')->create(['occurred_at' => now()]);
        $cashier = User::factory()->for($this->shop)->cashier()->create();

        $this->actingAs($cashier)->post(route('customers.transactions.store', $customer), [
            'type' => 'credit', 'amount' => '100', 'date' => '2026-12-23', 'over_limit' => '1',
        ])->assertSessionHasErrors('amount');

        $this->assertSame('450.00', number_format((float) $customer->balance(), 2, '.', ''));

        // a payment is never blocked
        $this->actingAs($cashier)->post(route('customers.transactions.store', $customer), [
            'type' => 'payment', 'amount' => '100', 'date' => '2026-12-23',
        ])->assertSessionHasNoErrors();
    }

    public function test_owner_can_go_over_the_limit_on_purpose(): void
    {
        $customer = $this->customer(['credit_limit' => '500.00']);
        Transaction::factory()->for($customer)->credit('450.00')->create(['occurred_at' => now()]);

        $this->post(route('customers.transactions.store', $customer), [
            'type' => 'credit', 'amount' => '100', 'date' => '2026-12-23',
        ])->assertSessionHasErrors('amount');

        $this->post(route('customers.transactions.store', $customer), [
            'type' => 'credit', 'amount' => '100', 'date' => '2026-12-23', 'over_limit' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('over_limit', $this->creditOf($customer)->credit_status);
        $this->get(route('customers.index', ['status' => 'over_limit']))->assertSee($customer->name);
    }

    public function test_customer_form_saves_term_limit_and_consent_date(): void
    {
        $this->post(route('customers.store'), [
            'name' => 'Nadia B.', 'phone' => '0612345678',
            'payment_term' => 'eom', 'credit_limit' => '2 000,50', 'whatsapp_consent' => '1',
        ])->assertSessionHasNoErrors();

        $customer = Customer::where('name', 'Nadia B.')->firstOrFail();
        $this->assertSame(PaymentTerm::EndOfMonth, $customer->payment_term);
        $this->assertSame('2000.50', $customer->credit_limit);
        $this->assertTrue($customer->whatsapp_consent_at->equalTo(now()));

        // editing later keeps the first consent date; unticking removes it
        Carbon::setTestNow('2026-12-30 09:00:00');
        $this->put(route('customers.update', $customer), ['name' => 'Nadia B.', 'phone' => '0612345678', 'whatsapp_consent' => '1']);
        $this->assertSame('2026-12-23', $customer->fresh()->whatsapp_consent_at->toDateString());
        $this->assertNull($customer->fresh()->credit_limit);

        $this->put(route('customers.update', $customer), ['name' => 'Nadia B.', 'phone' => '0612345678', 'whatsapp_consent' => '0']);
        $this->assertNull($customer->fresh()->whatsapp_consent_at);
    }

    public function test_owner_sets_the_shop_default_term(): void
    {
        $this->put(route('settings.profile'), [
            'name' => $this->owner->name, 'email' => $this->owner->email, 'locale' => 'fr',
            'shop_name' => 'Pharmacie Test', 'default_payment_term' => '15',
        ])->assertSessionHasNoErrors();

        $this->assertSame(PaymentTerm::Days15, $this->shop->fresh()->default_payment_term);
    }
}
