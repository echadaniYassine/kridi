<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamMemberReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $shop = Shop::factory()->create();
        $this->owner = User::factory()->for($shop)->create();
        $this->cashier = User::factory()->for($shop)->cashier()->create(['name' => 'Amine']);

        $customer = Customer::factory()->for($shop)->create(['name' => 'Nadia B.']);
        $this->actingAs($this->cashier);
        Transaction::factory()->for($customer)->credit('300.00')->create(['occurred_at' => now()->subDays(2), 'note' => 'Doliprane']);
        Transaction::factory()->for($customer)->payment('120.00')->create(['occurred_at' => now()->subDay()]);
        $this->actingAs($this->owner);
        Transaction::factory()->for($customer)->credit('999.00')->create(['note' => 'Ligne du patron']);
    }

    public function test_owner_sees_only_what_this_cashier_did(): void
    {
        $this->actingAs($this->owner)->get(route('team.members.show', $this->cashier))
            ->assertOk()
            ->assertSee('Amine')
            ->assertSee('300,00')
            ->assertSee('120,00')
            ->assertSee('Nadia B.')
            ->assertSee('40 % encaissé / crédité')
            ->assertDontSee('Ligne du patron');
    }

    public function test_owner_downloads_csv_and_pdf_reports(): void
    {
        $csv = $this->actingAs($this->owner)->get(route('team.members.csv', [$this->cashier, 'range' => 7]));
        $csv->assertOk()->assertDownload('rapport-amine-7j-'.now()->format('Y-m-d').'.csv');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('"Nadia B.";', $content);
        $this->assertStringContainsString('300,00', $content);
        $this->assertStringContainsString('-120,00', $content);
        $this->assertStringNotContainsString('Ligne du patron', $content);

        $pdf = $this->actingAs($this->owner)->get(route('team.members.pdf', $this->cashier));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_cashier_cannot_open_member_pages_or_reports(): void
    {
        $this->actingAs($this->cashier)->get(route('team.members.show', $this->owner))->assertForbidden();
        $this->actingAs($this->cashier)->get(route('team.members.csv', $this->cashier))->assertForbidden();
        $this->actingAs($this->cashier)->get(route('team.members.pdf', $this->cashier))->assertForbidden();
    }

    public function test_owner_cannot_open_another_shops_member(): void
    {
        $stranger = User::factory()->cashier()->create();

        $this->actingAs($this->owner)->get(route('team.members.show', $stranger))->assertNotFound();
        $this->actingAs($this->owner)->get(route('team.members.pdf', $stranger))->assertNotFound();
    }

    public function test_login_time_is_remembered(): void
    {
        auth()->logout();
        $this->post(route('login'), ['email' => $this->cashier->email, 'password' => 'password']);

        $this->assertNotNull($this->cashier->fresh()->last_login_at);
    }

    public function test_owner_sets_a_new_password_for_a_cashier_and_closes_their_sessions(): void
    {
        $owner = User::factory()->create();
        $cashier = User::factory()->cashier()->for($owner->shop)->create();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $cashier->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($owner)->get(route('team.index'))->assertSee('Nouveau mot de passe')->assertSee(route('team.members.password', $cashier));

        $this->patch(route('team.members.password', $cashier), [
            'password' => 'Nouveau-Pass-2027', 'password_confirmation' => 'Nouveau-Pass-2027',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Nouveau-Pass-2027', $cashier->fresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $cashier->id)->count());

        // not the owner's own password, not another shop, not by a cashier
        $this->patch(route('team.members.password', $owner), ['password' => 'x', 'password_confirmation' => 'x'])->assertForbidden();
        $this->patch(route('team.members.password', User::factory()->cashier()->create()), [])->assertNotFound();
        $this->actingAs($cashier->fresh())->patch(route('team.members.password', $cashier), [])->assertForbidden();
    }
}
