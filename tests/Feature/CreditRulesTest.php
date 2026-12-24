<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Support\CreditCycle;
use App\Support\CreditStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Monthly kridi: pay by the 5th of next month, oldest month first, blocked after 2 months, no advance. */
class CreditRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->customer = Customer::factory()->for($this->owner->shop)->create(['name' => 'Nadia Bennani']);
        $this->actingAs($this->owner);
    }

    private function credit(string $amount, string $at): void
    {
        Transaction::factory()->for($this->customer)->credit($amount)->create(['occurred_at' => $at]);
    }

    private function payment(string $amount, string $at): void
    {
        Transaction::factory()->for($this->customer)->payment($amount)->create(['occurred_at' => $at]);
    }

    private function creditOf(string $today): Customer
    {
        Carbon::setTestNow($today);

        return CreditStatus::forOne($this->customer->fresh());
    }

    public function test_november_credit_is_due_on_december_5(): void
    {
        $this->assertSame('2026-12-05 23:59:59', CreditCycle::dueDate(CarbonImmutable::parse('2026-11-01'))->toDateTimeString());
        $this->assertSame('2027-02-03 23:59:59', CreditCycle::blockDate(CarbonImmutable::parse('2026-11-01'))->toDateTimeString());
    }

    public function test_status_moves_from_ok_to_due_to_late_to_blocked(): void
    {
        $this->credit('300.00', '2026-11-10 10:00');

        $this->assertSame('ok', $this->creditOf('2026-11-28 10:00')->credit_status);
        $this->assertSame('due', $this->creditOf('2026-12-03 10:00')->credit_status);
        $this->assertSame('due', $this->creditOf('2026-12-05 22:00')->credit_status);

        $late = $this->creditOf('2026-12-06 09:00');
        $this->assertSame('late', $late->credit_status);
        $this->assertSame(1, $late->days_late);
        $this->assertFalse($late->blocked);

        // 49 and even 60 days late is still only late
        foreach (['2027-01-23 09:00' => 49, '2027-02-03 22:00' => 60] as $day => $late) {
            $state = $this->creditOf($day);
            $this->assertSame(['late', $late, false], [$state->credit_status, $state->days_late, $state->blocked]);
        }

        $blocked = $this->creditOf('2027-02-04 09:00');
        $this->assertSame('blocked', $blocked->credit_status);
        $this->assertTrue($blocked->blocked);
        $this->assertSame('Bloqué · 61 j de retard', CreditStatus::label($blocked));
    }

    public function test_payments_clear_the_oldest_month_first_and_remember_partial_payments(): void
    {
        $this->credit('200.00', '2026-10-05 10:00');
        $this->credit('100.00', '2026-10-20 10:00');
        $this->credit('150.00', '2026-11-12 10:00');
        $this->payment('120.00', '2026-11-15 18:00');
        $this->payment('180.00', '2026-12-15 18:00'); // October is now paid, 10 days late

        $months = CreditCycle::months(Transaction::query()->where('customer_id', $this->customer->id)->get());

        $this->assertSame(['2026-10', '2026-11'], $months->keys()->all());
        $this->assertSame(0, $months['2026-10']['left']);
        $this->assertSame('2026-12-15', $months['2026-10']['paid_at']->toDateString());
        $this->assertCount(2, $months['2026-10']['payments']);
        $this->assertSame(15000, $months['2026-11']['left']);
        $this->assertNull($months['2026-11']['paid_at']);

        // November still owed after Dec 5: late, but not blocked yet
        $state = $this->creditOf('2026-12-20 10:00');
        $this->assertSame('late', $state->credit_status);
        $this->assertSame('2026-12-05', $state->due_at->toDateString());
    }

    public function test_blocked_client_can_pay_but_not_take_credit(): void
    {
        $this->credit('300.00', '2026-10-10 10:00');
        Carbon::setTestNow('2027-01-10 10:00');

        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'credit', 'amount' => '50', 'date' => '2027-01-10',
        ])->assertSessionHasErrors('amount');

        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'payment', 'amount' => '100', 'date' => '2027-01-10',
        ])->assertSessionHasNoErrors();

        $this->get(route('customers.show', $this->customer))->assertSee('Crédit bloqué')->assertSee('Débloquer');
        $this->assertSame(1, $this->customer->transactions()->where('type', 'credit')->count());
    }

    public function test_credits_of_a_blocked_client_are_locked_but_payments_can_be_corrected(): void
    {
        $this->credit('300.00', '2026-10-10 10:00');
        $this->payment('20.00', '2026-12-01 10:00');
        Carbon::setTestNow('2027-01-10 10:00');
        $credit = $this->customer->transactions()->where('type', 'credit')->sole();
        $payment = $this->customer->transactions()->where('type', 'payment')->sole();

        $this->get(route('customers.show', $this->customer))
            ->assertSee('ses crédits sont verrouillés')
            ->assertDontSee(route('transactions.edit', $credit))
            ->assertSee(route('transactions.edit', $payment));

        $this->get(route('transactions.edit', $credit))->assertForbidden();
        $this->put(route('transactions.update', $credit), ['type' => 'credit', 'amount' => '10', 'date' => '2026-10-10'])->assertForbidden();
        $this->delete(route('transactions.destroy', $credit))->assertForbidden();
        $this->assertSame('300.00', $credit->fresh()->amount);
    }

    public function test_a_refused_payment_goes_back_to_the_form_even_after_the_offline_page_was_refreshed_in_the_background(): void
    {
        $this->credit('50.00', now()->toDateTimeString());
        $form = route('customers.transactions.create', [$this->customer, 'type' => 'payment']);

        $this->get($form);
        // the service worker and the sync refresh these in the background
        $this->get(route('offline'), ['X-Requested-With' => 'XMLHttpRequest']);
        $this->getJson(route('sync.snapshot'), ['X-Requested-With' => 'XMLHttpRequest']);

        // no Referer (the app sends none), so Laravel uses the last page saved in the session
        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'payment', 'amount' => '80', 'date' => now()->toDateString(),
        ])->assertRedirect($form)->assertSessionHasErrors(['amount' => 'Le client doit 50,00 DH : le paiement ne peut pas dépasser ce montant. Pour un paiement plus grand, ajoutez d’abord le crédit.']);
    }

    public function test_owner_can_unlock_until_the_end_of_the_month_and_it_is_logged(): void
    {
        $this->credit('300.00', '2026-10-10 10:00');
        Carbon::setTestNow('2027-01-10 10:00');

        $this->post(route('customers.unlock', $this->customer))->assertRedirect();
        $this->assertSame('2027-01-31', $this->customer->fresh()->credit_unlocked_until->toDateString());
        $this->assertDatabaseHas('activity_logs', ['action' => 'unlocked', 'subject_id' => $this->customer->id]);
        $this->assertSame('a débloqué le crédit de Nadia Bennani', ActivityLog::latest('id')->first()->description());

        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'credit', 'amount' => '50', 'date' => '2027-01-10',
        ])->assertSessionHasNoErrors();

        // still late, so it stays in the reminders
        $this->assertSame('late', $this->creditOf('2027-01-10 11:00')->credit_status);
        // February: the unlock is over
        $this->assertTrue($this->creditOf('2027-02-02 10:00')->blocked);
    }

    public function test_cashier_cannot_unlock(): void
    {
        $cashier = User::factory()->cashier()->for($this->owner->shop)->create();

        $this->actingAs($cashier)->post(route('customers.unlock', $this->customer))->assertForbidden();
    }

    public function test_no_advance_a_payment_cannot_be_more_than_the_debt(): void
    {
        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'payment', 'amount' => '10', 'date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->credit('80.00', now()->subHour()->toDateTimeString());

        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'payment', 'amount' => '80,01', 'date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->post(route('customers.transactions.store', $this->customer), [
            'type' => 'payment', 'amount' => '80', 'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('0.00', number_format($this->customer->fresh()->balance(), 2));
    }

    public function test_editing_a_payment_above_the_debt_or_deleting_a_paid_credit_is_refused(): void
    {
        $this->credit('100.00', now()->subDay()->toDateTimeString());
        $this->payment('60.00', now()->subHour()->toDateTimeString());
        $payment = $this->customer->transactions()->where('type', 'payment')->first();
        $credit = $this->customer->transactions()->where('type', 'credit')->first();

        $this->put(route('transactions.update', $payment), [
            'type' => 'payment', 'amount' => '150', 'date' => $payment->occurred_at->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->delete(route('transactions.destroy', $credit))->assertSessionHasErrors('amount');
        $this->assertNotSoftDeleted($credit);
    }

    public function test_new_client_form_saves_first_last_name_phone_and_address(): void
    {
        $this->post(route('customers.store'), [
            'first_name' => '  Fatima ', 'last_name' => 'Zahra  Alaoui', 'phone' => '06 61 22 33 44',
            'address' => 'Hay Salam,  rue 12', 'whatsapp_consent' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'first_name' => 'Fatima', 'last_name' => 'Zahra Alaoui', 'name' => 'Fatima Zahra Alaoui',
            'phone' => '212661223344', 'address' => 'Hay Salam, rue 12',
        ]);

        $this->post(route('customers.store'), ['first_name' => 'Omar', 'last_name' => 'B.'])
            ->assertSessionHasErrors('phone');
    }

    public function test_sign_up_asks_the_shop_type(): void
    {
        auth()->logout();

        $this->get(route('register'))->assertSee('Épicerie (hanout)')->assertSee('Aluminium / menuiserie');

        $this->post(route('register'), [
            'name' => 'Said', 'shop_name' => 'Alu Said', 'business_type' => 'aluminium',
            'email' => 'said@example.test', 'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $this->assertDatabaseHas('shops', ['name' => 'Alu Said', 'business_type' => 'aluminium']);
    }
}
