<?php

namespace Tests\Feature;

use App\Enums\GuaranteeStatus;
use App\Models\Customer;
use App\Models\Guarantee;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuaranteeTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private User $cashier;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->shop = Shop::factory()->create();
        User::factory()->for($this->shop)->create();
        $this->cashier = User::factory()->for($this->shop)->cashier()->create();
        $this->customer = Customer::factory()->for($this->shop)->create(['name' => 'Nadia B.']);
        $this->actingAs($this->cashier);
        Transaction::factory()->for($this->customer)->credit('1500.00')->create();
    }

    private function addCheque(array $extra = []): Guarantee
    {
        $this->post(route('customers.guarantees.store', $this->customer), [
            'kind' => 'cheque', 'amount' => '1 500,00', 'bank' => 'Attijariwafa', 'reference' => '4471203',
            'due_date' => today()->addDays(2)->toDateString(),
            'photo' => UploadedFile::fake()->image('cheque.jpg', 4000, 1800),
            ...$extra,
        ])->assertRedirect(route('customers.show', $this->customer))->assertSessionHasNoErrors();

        return Guarantee::latest('id')->firstOrFail();
    }

    public function test_cashier_adds_a_cheque_with_a_private_shrunk_photo(): void
    {
        $guarantee = $this->addCheque();

        $this->assertSame('1500.00', $guarantee->amount);
        $this->assertSame($this->cashier->id, $guarantee->created_by);
        $this->assertSame(GuaranteeStatus::Pending, $guarantee->status);
        Storage::disk('local')->assertExists($guarantee->photo_path);
        [$width] = getimagesizefromstring(Storage::disk('local')->get($guarantee->photo_path));
        $this->assertSame(1600, $width);

        $this->get(route('customers.show', $this->customer))->assertSee('4471203')->assertSee('Attijariwafa');
        $this->get(route('guarantees.index'))->assertSee('Nadia B.')->assertSee('500,00');
        $this->get(route('guarantees.photo', $guarantee))->assertOk();

        auth()->logout();
        $this->get(route('guarantees.photo', $guarantee))->assertRedirect(route('login'));
    }

    public function test_cashing_records_the_payment_once(): void
    {
        $guarantee = $this->addCheque();

        $this->patch(route('guarantees.status', $guarantee), ['status' => 'cashed', 'record_payment' => '1'])->assertRedirect();

        $guarantee->refresh();
        $this->assertSame(GuaranteeStatus::Cashed, $guarantee->status);
        $this->assertNotNull($guarantee->payment_id);
        $this->assertSame('0.00', number_format((float) $this->customer->balance(), 2, '.', ''));
        $this->assertDatabaseHas('activity_logs', ['subject_type' => 'guarantee', 'action' => 'cashed', 'user_id' => $this->cashier->id]);

        // a second click does nothing
        $this->patch(route('guarantees.status', $guarantee), ['status' => 'cashed', 'record_payment' => '1'])->assertStatus(422);
        $this->assertSame(2, Transaction::count());
    }

    public function test_bounced_cheque_keeps_the_debt(): void
    {
        $guarantee = $this->addCheque();

        $this->patch(route('guarantees.status', $guarantee), ['status' => 'returned']);

        $this->assertSame(GuaranteeStatus::Returned, $guarantee->fresh()->status);
        $this->assertSame('1500.00', number_format((float) $this->customer->balance(), 2, '.', ''));
        $this->get(route('guarantees.index', ['filter' => 'returned']))->assertSee('Nadia B.');
    }

    public function test_other_shops_cannot_see_or_touch_guarantees(): void
    {
        $guarantee = $this->addCheque();
        $other = User::factory()->create();

        $this->actingAs($other);
        $this->get(route('guarantees.photo', $guarantee))->assertNotFound();
        $this->patch(route('guarantees.status', $guarantee), ['status' => 'cashed'])->assertNotFound();
        $this->get(route('guarantees.index'))->assertDontSee('Nadia B.');
    }

    public function test_cashier_without_rights_cannot_delete(): void
    {
        $guarantee = $this->addCheque();

        $this->delete(route('guarantees.destroy', $guarantee))->assertForbidden();
        $this->assertNotSoftDeleted($guarantee);
    }

    public function test_photo_must_be_an_image(): void
    {
        $this->post(route('customers.guarantees.store', $this->customer), [
            'kind' => 'cheque', 'photo' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('photo');

        $this->assertSame(0, Guarantee::count());
    }
}
