<?php

namespace Database\Seeders;

use App\Enums\BusinessType;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo pharmacy with fake customers and transactions.
     * Owner: demo@kridi.test / password. Cashier: caissier@kridi.test / password
     */
    public function run(): void
    {
        $shop = Shop::factory()->create([
            'name' => 'Pharmacie Démo',
            'business_type' => BusinessType::Pharmacy,
        ]);

        $owner = User::factory()->for($shop)->create([
            'name' => 'Démo',
            'email' => 'demo@kridi.test',
        ]);

        $cashier = User::factory()->for($shop)->cashier()->create([
            'name' => 'Amine',
            'email' => 'caissier@kridi.test',
        ]);

        // Fake clients with monthly kridi: good payers, late payers and a few blocked ones
        Customer::factory(25)->for($shop)->create()->each(function (Customer $customer, int $i) use ($shop, $owner, $cashier) {
            $customer->forceFill([
                'whatsapp_consent_at' => fake()->optional(0.7)->dateTimeBetween('-3 months'),
            ])->saveQuietly();

            $profile = ['good', 'good', 'good', 'late', 'blocked'][$i % 5];
            $by = fn () => fake()->randomElement([$owner->id, $cashier->id]);

            foreach ([3, 2, 1, 0] as $ago) {
                $month = now()->startOfMonth()->subMonthsNoOverflow($ago);
                $total = 0;
                foreach (range(1, fake()->numberBetween(2, 6)) as $n) {
                    $amount = fake()->randomFloat(2, 10, 250);
                    $total += $amount;
                    $day = $ago === 0 ? fake()->numberBetween(1, max(1, now()->day)) : fake()->numberBetween(1, 28);
                    Transaction::factory()->for($customer)->credit(number_format($amount, 2, '.', ''))->create([
                        'shop_id' => $shop->id, 'created_by' => $by(),
                        'occurred_at' => $month->copy()->day($day)->setTime(fake()->numberBetween(8, 21), fake()->numberBetween(0, 59)),
                    ]);
                }

                // paying this month's credit: on time (by the 5th), late, or not at all
                $payAt = match ($profile) {
                    'good' => $ago >= 1 ? $month->copy()->addMonthNoOverflow()->day(fake()->numberBetween(1, 5)) : null,
                    'late' => $ago >= 2 ? $month->copy()->addMonthsNoOverflow(2)->day(fake()->numberBetween(1, 15)) : null,
                    default => null,
                };
                if ($payAt && $payAt->lte(now())) {
                    Transaction::factory()->for($customer)->payment(number_format($total, 2, '.', ''))->create([
                        'shop_id' => $shop->id, 'created_by' => $by(), 'occurred_at' => $payAt->setTime(18, 0),
                    ]);
                }
            }
        });

        // model events are off while seeding: build the receipts of the paid months now
        $this->command?->callSilent('kridi:receipts');
    }
}
