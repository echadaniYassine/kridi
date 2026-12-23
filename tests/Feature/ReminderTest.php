<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminder_link_has_the_number_and_the_encoded_balance(): void
    {
        $me = User::factory()->withShopName('Hanout Test')->create();
        $customer = Customer::factory()->for($me->shop)->create(['name' => 'Fatima', 'phone' => '212612345678']);
        Transaction::factory()->for($customer)->credit('1250.00')->create();

        $this->actingAs($me);
        $url = $customer->reminderUrl('fr', $customer->balance());

        $this->assertStringStartsWith('https://wa.me/212612345678?text=', $url);

        $text = rawurldecode(substr($url, strlen('https://wa.me/212612345678?text=')));
        $this->assertStringContainsString('Fatima', $text);
        $this->assertStringContainsString('Hanout Test', $text);
        $this->assertStringContainsString("1\u{202F}250,00", $text);
    }

    public function test_no_reminder_without_phone_or_without_debt(): void
    {
        $me = User::factory()->create();
        $noPhone = Customer::factory()->for($me->shop)->create(['phone' => null]);
        $paid = Customer::factory()->for($me->shop)->create();
        Transaction::factory()->for($noPhone)->credit('50.00')->create();
        Transaction::factory()->for($paid)->credit('50.00')->create();
        Transaction::factory()->for($paid)->payment('50.00')->create();

        $this->actingAs($me);

        $this->assertNull($noPhone->reminderUrl('fr', $noPhone->balance()));
        $this->assertNull($paid->reminderUrl('fr', $paid->balance()));
    }
}
