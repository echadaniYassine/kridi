<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Receipt;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-20 10:00');
        $this->owner = User::factory()->create();
        $this->customer = Customer::factory()->for($this->owner->shop)->create(['name' => 'Nadia Bennani']);
        $this->actingAs($this->owner);
    }

    private function op(string $type, string $amount, string $at): Transaction
    {
        return Transaction::factory()->for($this->customer)->{$type}($amount)->create(['occurred_at' => $at]);
    }

    public function test_a_month_paid_on_time_gets_its_receipt(): void
    {
        $this->op('credit', '120.00', '2026-11-03 10:00');
        $this->op('credit', '80.00', '2026-11-25 10:00');
        $this->assertSame(0, Receipt::count());

        $this->op('payment', '200.00', '2026-12-04 18:00');

        $receipt = Receipt::sole();
        $this->assertSame('2026-11-01', $receipt->month->toDateString());
        $this->assertSame('200.00', $receipt->credit_total);
        $this->assertSame(2, $receipt->credit_count);
        $this->assertSame('2026-12-05', $receipt->due_date->toDateString());
        $this->assertSame(0, $receipt->days_late);
        $this->assertSame($this->owner->shop_id, $receipt->shop_id);
    }

    public function test_partial_late_payments_are_remembered_and_the_receipt_shows_the_real_dates(): void
    {
        $this->op('credit', '300.00', '2026-10-10 10:00');
        $this->op('credit', '100.00', '2026-11-10 10:00');
        $this->op('payment', '150.00', '2026-11-15 18:00'); // half of October, after the margin
        $this->assertSame(0, Receipt::count());

        $this->op('payment', '200.00', '2026-12-15 18:00'); // rest of October + 50 for November

        $october = Receipt::sole();
        $this->assertSame('2026-10-01', $october->month->toDateString());
        $this->assertSame('2026-12-15', $october->paid_at->toDateString());
        $this->assertSame(40, $october->days_late); // due Nov 5
        $this->assertCount(2, $october->lines['payments']);
        $this->assertSame('150.00', $october->lines['payments'][1]['amount']);

        $this->op('payment', '50.00', '2027-01-04 18:00'); // November (due Dec 5) closed 30 days late
        $this->assertSame(2, Receipt::count());
        $this->assertSame(30, Receipt::whereDate('month', '2026-11-01')->sole()->days_late);
    }

    public function test_deleting_the_payment_that_closed_the_month_removes_the_receipt(): void
    {
        $this->op('credit', '90.00', '2026-12-02 10:00');
        $payment = $this->op('payment', '90.00', '2026-12-20 10:00');
        $this->assertSame(1, Receipt::count());

        $payment->delete();
        $this->assertSame(0, Receipt::count());

        $payment->restore();
        $this->assertSame(1, Receipt::count());
    }

    public function test_client_page_lists_receipts_and_the_pdf_opens_in_both_languages(): void
    {
        $this->op('credit', '90.00', '2026-11-02 10:00');
        $this->op('payment', '90.00', '2026-12-20 10:00');
        $receipt = Receipt::sole();

        $this->get(route('customers.show', $this->customer))
            ->assertSee('Reçus mensuels')->assertSee('Novembre 2026')->assertSee('15 jours de retard')
            ->assertSee(route('customers.receipts.pdf', [$this->customer, $receipt, 'lang' => 'ar']), false);

        foreach (['fr', 'ar'] as $lang) {
            $this->get(route('customers.receipts.pdf', [$this->customer, $receipt, 'lang' => $lang]))
                ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        $this->assertSame('fr', app()->getLocale()); // the app language is back after an Arabic PDF
    }

    public function test_receipts_of_another_shop_or_another_client_are_hidden(): void
    {
        $this->op('credit', '90.00', '2026-11-02 10:00');
        $this->op('payment', '90.00', '2026-12-01 10:00');
        $receipt = Receipt::sole();
        $other = Customer::factory()->for($this->owner->shop)->create();

        $this->get(route('customers.receipts.pdf', [$other, $receipt]))->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get(route('customers.receipts.pdf', [$this->customer, $receipt]))->assertNotFound();
    }

    public function test_backfill_command_builds_receipts_for_existing_data(): void
    {
        Transaction::withoutEvents(function () {
            foreach (['credit', 'payment'] as $i => $type) {
                Transaction::factory()->for($this->customer)->{$type}('50.00')
                    ->create(['shop_id' => $this->customer->shop_id, 'occurred_at' => '2026-11-0'.($i + 2).' 10:00']);
            }
        });
        $this->assertSame(0, Receipt::count());

        $this->artisan('kridi:receipts')->assertSuccessful();
        $this->assertSame(1, Receipt::count());
    }
}
