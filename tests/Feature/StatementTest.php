<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_statement_page_shows_the_running_balance(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me)->create(['name' => 'Fatima']);
        Transaction::factory()->for($customer)->credit('100.00')->create(['occurred_at' => now()->subDays(3)]);
        Transaction::factory()->for($customer)->credit('50.50')->create(['occurred_at' => now()->subDays(2)]);
        Transaction::factory()->for($customer)->payment('30.00')->create(['occurred_at' => now()->subDay()]);

        $this->actingAs($me)
            ->get(route('customers.statement', $customer))
            ->assertOk()
            ->assertSee('Fatima')
            ->assertSeeInOrder(["100,00", "150,50", "120,50"]);
    }

    public function test_pdf_download_is_a_real_pdf(): void
    {
        $me = User::factory()->create();
        $customer = Customer::factory()->for($me)->create(['name' => 'فاطمة الزهراء']);
        Transaction::factory()->for($customer)->credit('85.00')->create();

        $response = $this->actingAs($me)->get(route('customers.statement.pdf', $customer));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_another_shop_cannot_read_the_statement(): void
    {
        $me = User::factory()->create();
        $theirs = Customer::factory()->for(User::factory())->create();

        $this->actingAs($me)->get(route('customers.statement', $theirs))->assertNotFound();
        $this->actingAs($me)->get(route('customers.statement.pdf', $theirs))->assertNotFound();
    }
}
