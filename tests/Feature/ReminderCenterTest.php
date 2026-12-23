<?php

namespace Tests\Feature;

use App\Enums\PaymentTerm;
use App\Models\Customer;
use App\Models\Reminder;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReminderCenterTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->shop = Shop::factory()->create();
        User::factory()->for($this->shop)->create();
        $this->cashier = User::factory()->for($this->shop)->cashier()->create(['name' => 'Amine']);
        $this->actingAs($this->cashier);
    }

    private function owing(string $name, string $creditDay, ?string $phone = '212612345678'): Customer
    {
        $customer = Customer::factory()->for($this->shop)->create([
            'name' => $name, 'phone' => $phone, 'payment_term' => PaymentTerm::Days15,
        ]);
        Transaction::factory()->for($customer)->credit('200.00')->create(['occurred_at' => $creditDay.' 12:00']);

        return $customer;
    }

    public function test_center_lists_late_and_due_customers(): void
    {
        $this->owing('Nadia Retard', '2026-11-20');           // due Dec 5: late
        $this->owing('Omar Bientot', '2026-12-09');           // due Dec 24: soon
        $this->owing('Salma Ok', '2026-12-20');               // due Jan 4: fine
        $this->owing('Rachid Sans Tel', '2026-11-20', null);  // late, no phone

        $this->get(route('reminders.index'))
            ->assertOk()
            ->assertSeeInOrder(['À relancer aujourd’hui', 'Nadia Retard', 'Échéance dans les', 'Omar Bientot'])
            ->assertDontSee('Salma Ok')
            ->assertSee('1 client en retard n’a pas de téléphone');
    }

    public function test_reminding_logs_it_and_opens_whatsapp(): void
    {
        $customer = $this->owing('Nadia Retard', '2026-11-20');

        $response = $this->post(route('customers.remind', $customer), ['locale' => 'ar']);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/212612345678?text=', $response->headers->get('Location'));
        $this->assertDatabaseHas('reminders', [
            'customer_id' => $customer->id, 'user_id' => $this->cashier->id, 'locale' => 'ar', 'balance' => '200.00', 'shop_id' => $this->shop->id,
        ]);

        // reminded: leaves the to-do list for 3 days, shows in history
        $this->get(route('reminders.index'))
            ->assertSeeInOrder(['Relancés récemment', 'Nadia Retard', 'Historique des relances', 'Vous'])
            ->assertSee('Personne pour le moment.');
        $this->get(route('customers.show', $customer))->assertSee('Dernière relance');

        Carbon::setTestNow('2026-12-27 10:00:00');
        $this->get(route('reminders.index'))->assertSeeInOrder(['À relancer aujourd’hui', 'Nadia Retard', 'Relancés récemment']);
    }

    public function test_no_reminder_without_phone_or_debt(): void
    {
        $noPhone = $this->owing('Rachid Sans Tel', '2026-11-20', null);
        $this->post(route('customers.remind', $noPhone), ['locale' => 'fr'])->assertRedirect()->assertSessionHas('status');

        $paid = Customer::factory()->for($this->shop)->create();
        $this->post(route('customers.remind', $paid), ['locale' => 'fr'])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(0, Reminder::count());
    }

    public function test_cannot_remind_another_shops_customer(): void
    {
        $stranger = Customer::factory()->create();

        $this->post(route('customers.remind', $stranger), ['locale' => 'fr'])->assertNotFound();
        $this->assertSame(0, Reminder::withoutGlobalScopes()->count());
    }

    public function test_sidebar_shows_how_many_to_remind(): void
    {
        $this->owing('Nadia Retard', '2026-11-20');
        $this->owing('Omar Bientot', '2026-12-09');

        $this->get(route('dashboard'))->assertSeeInOrder(['Relances', '2']);
    }
}
