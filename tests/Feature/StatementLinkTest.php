<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatementLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_opens_statement_from_private_link_without_account(): void
    {
        $user = User::factory()->cashier()->create();
        $customer = Customer::factory()->for($user->shop)->create(['name' => 'Nadia B.']);
        $this->actingAs($user);
        Transaction::factory()->for($customer)->credit('250.00')->create(['note' => 'Doliprane']);

        $this->post(route('customers.share', $customer))->assertRedirect();
        $url = $customer->fresh()->shareUrl();
        $this->assertNotNull($url);
        $this->get(route('customers.show', $customer))->assertSee($url);
        $this->assertStringContainsString(rawurlencode('Votre relevé'), $customer->fresh()->reminderUrl('fr', '250.00'));

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Nadia B.')->assertSee('250,00')->assertSee('Doliprane')
            ->assertDontSee(route('customers.show', $customer));
        $pdf = $this->get($url.'/pdf');
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_new_link_kills_the_old_one_and_disable_kills_all(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->for($user->shop)->create();
        $this->actingAs($user);

        $this->post(route('customers.share', $customer));
        $old = $customer->fresh()->shareUrl();
        $this->post(route('customers.share', $customer));
        $new = $customer->fresh()->shareUrl();
        $this->assertNotSame($old, $new);

        $this->delete(route('customers.unshare', $customer));
        $this->assertNull($customer->fresh()->share_token);

        auth()->logout();
        $this->get($old)->assertNotFound();
        $this->get($new)->assertNotFound();
        $this->get('/s/'.str_repeat('a', 40))->assertNotFound();
        $this->get('/s/short')->assertNotFound();
    }

    public function test_cannot_share_another_shops_customer(): void
    {
        $user = User::factory()->create();
        $stranger = Customer::factory()->create();

        $this->actingAs($user)->post(route('customers.share', $stranger))->assertNotFound();
        $this->assertNull($stranger->fresh()->share_token);
    }

    public function test_link_expires_after_seven_days(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->for($user->shop)->create();
        $this->actingAs($user);

        $this->post(route('customers.share', $customer));
        $url = $customer->fresh()->shareUrl();
        $token = $customer->fresh()->share_token;

        $this->travel(Customer::SHARE_DAYS)->days();
        $this->travel(1)->minutes();

        $this->assertNull($customer->fresh()->shareUrl());
        $this->assertStringNotContainsString(rawurlencode('Votre relevé'), $customer->fresh()->reminderUrl('fr', '100.00'));
        $this->get(route('customers.show', $customer))->assertSee('Expiré le')->assertSee('Créer le lien')->assertDontSee($url);

        auth()->logout();
        $this->get($url)->assertStatus(410)->assertSee('Ce lien a expiré')->assertDontSee($customer->name);
        $this->get($url.'/pdf')->assertStatus(410);

        $this->actingAs($user)->post(route('customers.share', $customer));
        $this->assertNotSame($token, $customer->fresh()->share_token);
        auth()->logout();
        $this->get($customer->fresh()->shareUrl())->assertOk();
    }
}
