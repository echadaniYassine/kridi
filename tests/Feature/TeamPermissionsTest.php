<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private User $owner;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shop = Shop::factory()->create();
        $this->owner = User::factory()->for($this->shop)->create();
        $this->cashier = User::factory()->for($this->shop)->cashier()->create();
    }

    public function test_only_the_owner_opens_the_team_page(): void
    {
        $this->actingAs($this->owner)->get(route('team.index'))->assertOk()->assertSee($this->cashier->name)->assertSee(route('team.members.show', $this->cashier));
        $this->actingAs($this->cashier)->get(route('team.index'))->assertForbidden();
    }

    public function test_owner_adds_a_cashier_who_can_then_log_in(): void
    {
        $this->actingAs($this->owner)->post(route('team.members.store'), [
            'name' => 'Amine',
            'email' => 'amine@example.test',
            'password' => 'Caisse-2026-ok',
            'password_confirmation' => 'Caisse-2026-ok',
        ])->assertSessionHasNoErrors();

        $amine = User::where('email', 'amine@example.test')->firstOrFail();
        $this->assertSame(Role::Cashier, $amine->role);
        $this->assertSame($this->shop->id, $amine->shop_id);

        auth()->logout();
        $this->post(route('login'), ['email' => 'amine@example.test', 'password' => 'Caisse-2026-ok'])
            ->assertRedirect('/dashboard');
    }

    public function test_a_cashier_cannot_add_team_members(): void
    {
        $this->actingAs($this->cashier)->post(route('team.members.store'), [
            'name' => 'X', 'email' => 'x@example.test', 'password' => 'Caisse-2026-ok', 'password_confirmation' => 'Caisse-2026-ok',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }

    public function test_a_removed_cashier_cannot_log_in_and_is_logged_out(): void
    {
        $this->actingAs($this->owner)->patch(route('team.members.access', $this->cashier))->assertRedirect();
        $this->assertNotNull($this->cashier->fresh()->disabled_at);

        // already logged in somewhere: logged out on the next click
        $this->actingAs($this->cashier->fresh())->get(route('customers.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => $this->cashier->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_owner_cannot_remove_themself_or_another_shops_user(): void
    {
        $stranger = User::factory()->cashier()->create();

        $this->actingAs($this->owner)->patch(route('team.members.access', $this->owner))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('team.members.access', $stranger))->assertNotFound();
    }

    public function test_by_default_a_cashier_adds_credit_and_payment_but_cannot_edit_or_delete(): void
    {
        $customer = Customer::factory()->for($this->shop)->create();
        $line = Transaction::factory()->for($customer)->credit('100.00')->create();

        $this->actingAs($this->cashier);
        foreach (['credit', 'payment'] as $type) {
            $this->post(route('customers.transactions.store', $customer), [
                'type' => $type, 'amount' => '10', 'date' => now()->toDateString(),
            ])->assertRedirect(route('customers.show', $customer));
        }

        $this->get(route('transactions.edit', $line))->assertForbidden();
        $this->put(route('transactions.update', $line), ['type' => 'credit', 'amount' => '1', 'date' => now()->toDateString()])->assertForbidden();
        $this->delete(route('transactions.destroy', $line))->assertForbidden();
        $this->delete(route('customers.destroy', $customer))->assertForbidden();

        $this->assertSame('100.00', $line->fresh()->amount);
        $this->assertNotSoftDeleted($customer);
    }

    public function test_owner_can_allow_edits_and_block_credit_for_cashiers(): void
    {
        $customer = Customer::factory()->for($this->shop)->create();
        $line = Transaction::factory()->for($customer)->credit('100.00')->create();

        $this->actingAs($this->owner)->put(route('team.members.permissions', $this->cashier), [
            'permissions' => ['take_payment', 'edit_delete'],
        ])->assertRedirect();

        // each member has their own switches: another cashier keeps the defaults
        $other = User::factory()->cashier()->for($this->shop)->create();
        $this->assertFalse($other->hasPermission(Permission::EditDelete));

        $this->actingAs($this->cashier->fresh());
        $this->put(route('transactions.update', $line), ['type' => 'credit', 'amount' => '90', 'date' => now()->toDateString()])
            ->assertRedirect();
        $this->assertSame('90.00', $line->fresh()->amount);

        $this->post(route('customers.transactions.store', $customer), [
            'type' => 'credit', 'amount' => '10', 'date' => now()->toDateString(),
        ])->assertForbidden();
        $this->get(route('customers.transactions.create', [$customer, 'type' => 'credit']))->assertForbidden();
    }

    public function test_the_activity_log_records_who_did_what(): void
    {
        $customer = Customer::factory()->for($this->shop)->create(['name' => 'Nadia B.']);

        $this->actingAs($this->cashier)->post(route('customers.transactions.store', $customer), [
            'type' => 'credit', 'amount' => '214', 'date' => now()->toDateString(),
        ]);
        $line = Transaction::where('customer_id', $customer->id)->firstOrFail();

        $this->actingAs($this->owner)->put(route('transactions.update', $line), [
            'type' => 'credit', 'amount' => '200', 'date' => now()->toDateString(),
        ]);
        $this->actingAs($this->owner)->delete(route('transactions.destroy', $line));

        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->cashier->id, 'action' => 'created', 'subject_type' => 'transaction']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->owner->id, 'action' => 'updated', 'subject_type' => 'transaction']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->owner->id, 'action' => 'deleted', 'subject_type' => 'transaction']);

        $this->actingAs($this->owner)->get(route('team.index'))
            ->assertSee('Nadia B.')
            ->assertSee('214,00')
            ->assertSee('200,00');
    }

    public function test_the_activity_log_never_shows_another_shop(): void
    {
        $otherCustomer = Customer::factory()->create(['name' => 'Client Voisin']);
        Transaction::factory()->for($otherCustomer)->credit('50.00')->create();

        $this->actingAs($this->owner)->get(route('team.index'))->assertDontSee('Client Voisin');
    }

    public function test_owner_edits_a_members_profile_from_administration(): void
    {
        config(['kridi.admin_email' => 'boss@example.test']);

        $this->actingAs($this->owner)->patch(route('team.members.update', $this->cashier), ['name' => 'Amine B.', 'email' => 'amine@example.test'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Amine B.', 'amine@example.test'], [$this->cashier->fresh()->name, $this->cashier->fresh()->email]);

        // the admin address can't be taken, and another shop's member is out of reach
        $this->patch(route('team.members.update', $this->cashier), ['name' => 'X', 'email' => 'boss@example.test'])
            ->assertSessionHasErrorsIn('profile'.$this->cashier->id, ['email']);
        $stranger = User::factory()->cashier()->create();
        $this->patch(route('team.members.update', $stranger), ['name' => 'X', 'email' => 'x@example.test'])->assertNotFound();

        $this->actingAs($this->cashier->fresh())->patch(route('team.members.update', $this->cashier), ['name' => 'Y', 'email' => 'y@example.test'])
            ->assertForbidden();
    }
}
