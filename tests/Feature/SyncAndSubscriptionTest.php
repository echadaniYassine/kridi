<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_an_unpaid_shop_is_stopped_completely_until_the_admin_records_a_payment(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($customer)->credit('100.00')->create();
        $me->shop->forceFill(['paid_until' => today()->subDay()])->save();
        $this->actingAs($me);

        foreach ([route('dashboard'), route('customers.show', $customer), route('settings.edit'), route('customers.statement.pdf', $customer)] as $url) {
            $this->get($url)->assertRedirect(route('subscription.ended'));
        }
        $this->post(route('customers.transactions.store', $customer), ['type' => 'payment', 'amount' => '40', 'date' => now()->toDateString()])
            ->assertRedirect(route('subscription.ended'));
        $this->get(route('subscription.ended'))->assertOk()->assertSee('Abonnement terminé');
        $this->getJson(route('sync.snapshot'))->assertOk()->assertJsonPath('shop.active', false)->assertJsonCount(0, 'customers');
        $this->assertSame('100.00', $customer->balance());

        $me->shop->forceFill(['paid_until' => today()->addMonth()])->save();
        $this->actingAs($me->fresh())->get(route('dashboard'))->assertOk();
        $this->get(route('subscription.ended'))->assertRedirect(route('dashboard'));
    }

    public function test_work_done_offline_while_paid_is_kept_but_nothing_dated_after_the_end(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        $me->shop->forceFill(['paid_until' => today()->subDays(2)])->save();
        $op = fn (int $daysAgo) => ['uuid' => (string) Str::uuid7(), 'customer_uuid' => $customer->uuid, 'type' => 'credit', 'amount' => '10', 'date' => today()->subDays($daysAgo)->toDateString()];

        $results = $this->actingAs($me)->postJson(route('sync.push'), ['operations' => [$op(3), $op(2), $op(0)]])->assertOk()->json('results');

        $this->assertSame(['ok', 'ok', 'rejected'], collect($results)->pluck('status')->all());
        $this->assertSame('20.00', $customer->balance());
    }

    public function test_snapshot_carries_the_history_and_a_new_offline_client_keeps_note_and_consent(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($customer)->credit('30.00')->create(['created_by' => $me->id, 'note' => 'Lait']);

        $this->actingAs($me)->getJson(route('sync.snapshot'))
            ->assertJsonPath('customers.0.operations.0.note', 'Lait')
            ->assertJsonPath('customers.0.operations.0.mine', true)
            ->assertJsonStructure(['now', 'totals' => ['payment_month']]);

        $this->postJson(route('sync.push'), ['customers' => [['uuid' => (string) Str::uuid7(), 'first_name' => 'Sara', 'last_name' => 'Idrissi', 'phone' => '0655443322', 'note' => 'Voisine']]])
            ->assertJsonPath('results.0.status', 'ok');
        $new = Customer::where('first_name', 'Sara')->sole();
        $this->assertSame('Voisine', $new->note);
        $this->assertNotNull($new->whatsapp_consent_at);
    }

    public function test_admin_sets_a_members_permissions_and_password(): void
    {
        $cashier = User::factory()->cashier()->create();
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->put(route('admin.users.permissions', $cashier), ['permissions' => ['view_reports']])->assertSessionHasNoErrors();
        $this->assertTrue($cashier->fresh()->hasPermission(Permission::ViewReports));
        $this->assertFalse($cashier->fresh()->hasPermission(Permission::AddCredit));

        $this->patch(route('admin.users.password', $cashier), ['password' => 'Newpass123', 'password_confirmation' => 'Newpass123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Newpass123', $cashier->fresh()->password));
    }

    public function test_admin_sees_last_connection_ip_and_browser_and_can_stop_an_account_or_a_shop(): void
    {
        $owner = User::factory()->create(['email' => 'shop@example.test']);
        $this->actingAs($owner)->withServerVariables(['REMOTE_ADDR' => '41.92.10.5'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) Chrome/130 Mobile Safari/537.36')->get(route('dashboard'))->assertOk();
        $this->assertDatabaseHas('user_connections', ['user_id' => $owner->id, 'ip' => '41.92.10.5']);
        $this->get(route('admin.users.index'))->assertNotFound();

        $admin = $this->platformAdmin();
        $this->flushSession();
        $this->actingAs($admin);
        $this->get(route('admin.users.index'))->assertOk();
        $this->assertSame(['41.92.10.5', 'Chrome · Android'], [$owner->connections()->first()->ip, $owner->connections()->first()->device()]);
        $this->get(route('admin.users.index'))->assertSee('shop@example.test')->assertSee('41.92.10.5')->assertSee('Chrome · Android');
        $this->get(route('admin.users.show', $owner))->assertOk()->assertSee('41.92.10.5');

        $this->patch(route('admin.shops.suspension', $owner->shop), ['suspended' => 1])->assertSessionHasNoErrors();
        $this->assertFalse($owner->shop->fresh()->isActive());
        $this->actingAs($owner->fresh())->get(route('dashboard'))->assertRedirect(route('subscription.ended'));

        $this->actingAs($admin)->patch(route('admin.shops.suspension', $owner->shop), ['suspended' => 0]);
        $this->patch(route('admin.users.access', $owner), ['disabled' => 1])->assertSessionHasNoErrors();
        $this->actingAs($owner->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs($admin)->delete(route('admin.users.logout', $admin))->assertForbidden();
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

    public function test_only_the_one_admin_account_opens_the_admin_and_records_a_payment(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('admin.shops.index'))->assertNotFound();

        $admin = $this->platformAdmin();
        // the flag alone is not enough: it must be the account named in .env
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner->fresh())->get(route('admin.home'))->assertNotFound();
        $owner->forceFill(['is_admin' => false])->save();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.home'));
        $this->get(route('admin.home'))->assertOk()->assertSee('Vue d’ensemble')->assertSee('data-area-chart', false)->assertDontSee(route('customers.create'));
        $this->get(route('admin.shops.index'))->assertOk()->assertSee($owner->shop->name);

        $this->post(route('admin.shops.payments.store', $owner->shop), ['paid_until' => today()->addMonth()->toDateString(), 'amount' => '49'])
            ->assertSessionHasNoErrors();
        $this->assertSame(today()->addMonth()->toDateString(), $owner->shop->fresh()->paid_until->toDateString());
        $this->assertDatabaseHas('subscription_payments', ['shop_id' => $owner->shop_id, 'amount' => '49.00', 'recorded_by' => $admin->id]);
    }

    public function test_admin_seeder_uses_the_env_account_and_can_run_twice(): void
    {
        config(['kridi.admin_email' => 'boss@example.test', 'kridi.admin_password' => 'Secret12345']);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'boss@example.test')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->shop->isActive());
        $this->post(route('login'), ['email' => 'boss@example.test', 'password' => 'Secret12345'])->assertRedirect();
        $this->assertAuthenticatedAs($admin);

        config(['kridi.admin_email' => null]);
        $this->seed(AdminSeeder::class);
        $this->assertSame(1, User::where('is_admin', true)->count());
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

    private function platformAdmin(): User
    {
        config(['kridi.admin_email' => 'boss@example.test']);
        $admin = User::factory()->create(['email' => 'boss@example.test']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }
}
