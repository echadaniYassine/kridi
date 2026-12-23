<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SyncAndSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_lists_only_this_shops_clients_with_balance_and_status(): void
    {
        $me = User::factory()->create();
        $mine = Customer::factory()->for($me->shop)->create(['name' => 'Nadia B.']);
        Transaction::factory()->for($mine)->credit('120.00')->create();
        Customer::factory()->create(['name' => 'Client Voisin']);

        $this->actingAs($me)->getJson(route('sync.snapshot'))
            ->assertOk()
            ->assertJsonCount(1, 'customers')
            ->assertJsonPath('customers.0.name', 'Nadia B.')
            ->assertJsonPath('customers.0.balance', '120.00')
            ->assertJsonPath('can.credit', true)
            ->assertJsonStructure(['csrf', 'shop' => ['active', 'paid_until']]);
    }

    public function test_offline_batch_creates_client_and_operations_once_even_if_sent_twice(): void
    {
        $me = User::factory()->create();
        $client = (string) Str::uuid7();
        $batch = [
            'customers' => [['uuid' => $client, 'first_name' => 'Omar', 'last_name' => 'Alami', 'phone' => '06 61 00 11 22']],
            'operations' => [
                ['uuid' => (string) Str::uuid7(), 'customer_uuid' => $client, 'type' => 'credit', 'amount' => '200', 'date' => now()->toDateString(), 'note' => 'Sucre'],
                ['uuid' => (string) Str::uuid7(), 'customer_uuid' => $client, 'type' => 'payment', 'amount' => '50', 'date' => now()->toDateString()],
            ],
        ];

        $first = $this->actingAs($me)->postJson(route('sync.push'), $batch)->assertOk();
        $this->assertSame(['ok', 'ok', 'ok'], collect($first->json('results'))->pluck('status')->all());

        $second = $this->postJson(route('sync.push'), $batch)->assertOk();
        $this->assertSame(['duplicate', 'duplicate', 'duplicate'], collect($second->json('results'))->pluck('status')->all());

        $customer = Customer::sole();
        $this->assertSame('Omar Alami', $customer->name);
        $this->assertSame('150.00', $customer->balance());
        $this->assertSame(2, Transaction::count());
    }

    public function test_offline_items_follow_the_same_rules(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        $stranger = Customer::factory()->create();

        $results = $this->actingAs($me)->postJson(route('sync.push'), ['operations' => [
            ['uuid' => (string) Str::uuid7(), 'customer_id' => $customer->id, 'type' => 'payment', 'amount' => '10', 'date' => now()->toDateString()], // no advance
            ['uuid' => (string) Str::uuid7(), 'customer_id' => $stranger->id, 'type' => 'credit', 'amount' => '10', 'date' => now()->toDateString()], // other shop
            ['uuid' => (string) Str::uuid7(), 'customer_id' => $customer->id, 'type' => 'credit', 'amount' => '-5', 'date' => now()->toDateString()],
        ]])->assertOk()->json('results');

        $this->assertSame(['rejected', 'rejected', 'rejected'], collect($results)->pluck('status')->all());
        $this->assertSame('Client introuvable.', $results[1]['reason']);
        $this->assertSame(0, Transaction::withoutGlobalScopes()->count());

        $this->postJson(route('sync.push'), ['operations' => [['uuid' => 'not-a-uuid']]])->assertUnprocessable();
    }

    public function test_after_the_subscription_ends_the_shop_can_still_view_and_take_payments_but_not_add_credit(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($customer)->credit('100.00')->create();
        $me->shop->forceFill(['paid_until' => today()->subDay()])->save();
        $this->actingAs($me);

        $this->get(route('dashboard'))->assertSee('Abonnement terminé le');
        $this->get(route('customers.show', $customer))->assertOk();

        $this->post(route('customers.transactions.store', $customer), ['type' => 'credit', 'amount' => '10', 'date' => now()->toDateString()])
            ->assertSessionHasErrors('amount');
        $this->post(route('customers.transactions.store', $customer), ['type' => 'payment', 'amount' => '40', 'date' => now()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->post(route('customers.store'), ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0612121212'])
            ->assertSessionHasErrors('first_name');

        $this->assertSame('60.00', $customer->balance());
    }

    public function test_new_shop_gets_a_trial_and_a_reminder_in_the_last_week(): void
    {
        $this->post(route('register'), [
            'name' => 'Said', 'shop_name' => 'Hanout Said', 'business_type' => 'grocery',
            'email' => 'said@example.test', 'password' => 'Password123', 'password_confirmation' => 'Password123',
        ]);
        $shop = Shop::where('name', 'Hanout Said')->sole();
        $this->assertSame(today()->addDays(Shop::TRIAL_DAYS)->toDateString(), $shop->paid_until->toDateString());

        $this->travel(Shop::TRIAL_DAYS - 3)->days();
        $this->get(route('dashboard'))->assertSee('Votre abonnement se termine dans 3 jours.');
    }

    public function test_only_the_platform_admin_with_two_step_login_opens_the_admin_and_records_a_payment(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('admin.shops.index'))->assertNotFound();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get(route('admin.shops.index'))->assertRedirect(route('settings.edit'));

        $admin->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin->fresh())->get(route('admin.shops.index'))->assertOk()->assertSee($owner->shop->name);

        $this->post(route('admin.shops.payments.store', $owner->shop), ['paid_until' => today()->addMonth()->toDateString(), 'amount' => '49'])
            ->assertSessionHasNoErrors();
        $this->assertSame(today()->addMonth()->toDateString(), $owner->shop->fresh()->paid_until->toDateString());
        $this->assertDatabaseHas('subscription_payments', ['shop_id' => $owner->shop_id, 'amount' => '49.00', 'recorded_by' => $admin->id]);
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create(['email' => 'me@example.test']);

        $this->artisan('kridi:make-admin', ['email' => 'me@example.test'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);
        $this->artisan('kridi:make-admin', ['email' => 'nobody@example.test'])->assertFailed();
    }

    public function test_offline_notebook_page_and_installable_app_files(): void
    {
        $this->get(route('offline'))->assertRedirect(route('login'));

        $me = User::factory()->create();
        $this->actingAs($me)->get(route('offline'))
            ->assertOk()
            ->assertSee('id="offline-app"', false)
            ->assertSee('name="kridi-user" content="'.$me->id.'"', false);

        $this->get(route('dashboard'))->assertSee('rel="manifest"', false)->assertSee('data-logout', false);
        $this->assertFileExists(public_path('sw.js'));
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('standalone', $manifest['display']);
    }

    public function test_snapshot_gives_a_sync_id_to_rows_created_without_one(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Customer::withoutGlobalScopes()->whereKey($customer->id)->update(['uuid' => null]);

        $uuid = $this->actingAs($me)->getJson(route('sync.snapshot'))->json('customers.0.uuid');
        $this->assertNotNull($uuid);
        $this->assertSame($uuid, $customer->fresh()->uuid);
    }
}
