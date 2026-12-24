<?php

namespace Database\Seeders;

use App\Enums\BusinessType;
use App\Models\ActivityLog;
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
     * Demo pharmacy, fake data only.
     * Owner (admin): demo@kridi.test / password, 3 clients.
     * Two assistants: caissier@kridi.test and caissiere@kridi.test / password, 2 clients each.
     * Each person records the operations of their own clients, so the team page and the
     * member reports show who did what.
     */
    public function run(): void
    {
        $shop = Shop::factory()->create([
            'name' => 'Pharmacie Démo',
            'business_type' => BusinessType::Pharmacy,
        ]);

        $owner = User::factory()->for($shop)->create(['name' => 'Démo', 'email' => 'demo@kridi.test']);
        $amine = User::factory()->for($shop)->cashier()->create(['name' => 'Amine', 'email' => 'caissier@kridi.test']);
        $salma = User::factory()->for($shop)->cashier()->create(['name' => 'Salma', 'email' => 'caissiere@kridi.test']);

        // who looks after which clients, and how each client pays
        $plan = [
            [$owner, 'good'], [$owner, 'late'], [$owner, 'blocked'],
            [$amine, 'good'], [$amine, 'blocked'],
            [$salma, 'good'], [$salma, 'late'],
        ];

        foreach ($plan as [$user, $profile]) {
            $customer = Customer::factory()->for($shop)->create([
                'whatsapp_consent_at' => fake()->optional(0.7)->dateTimeBetween('-3 months'),
                'created_at' => now()->subMonthsNoOverflow(4),
            ]);
            $this->log($user, 'created', 'customer', $customer->id, ['customer' => $customer->name], $customer->created_at);

            foreach ([3, 2, 1, 0] as $ago) {
                $month = now()->startOfMonth()->subMonthsNoOverflow($ago);
                $total = 0;
                foreach (range(1, fake()->numberBetween(2, 5)) as $n) {
                    $amount = fake()->randomFloat(2, 10, 250);
                    $total += $amount;
                    $day = $ago === 0 ? fake()->numberBetween(1, max(1, now()->day)) : fake()->numberBetween(1, 28);
                    $this->operation($user, $customer, 'credit', $amount,
                        $month->copy()->day($day)->setTime(fake()->numberBetween(8, 21), fake()->numberBetween(0, 59)));
                }

                // paying this month's credit: on time (by the 5th), late, or not at all
                $payAt = match ($profile) {
                    'good' => $ago >= 1 ? $month->copy()->addMonthNoOverflow()->day(fake()->numberBetween(1, 5)) : null,
                    'late' => $ago >= 2 ? $month->copy()->addMonthsNoOverflow(2)->day(fake()->numberBetween(1, 15)) : null,
                    default => null,
                };
                if ($payAt && $payAt->lte(now())) {
                    $this->operation($user, $customer, 'payment', $total, $payAt->setTime(18, 0));
                }
            }
        }

        // model events are off while seeding: build the receipts of the paid months now
        $this->command?->callSilent('kridi:receipts');

        $this->call(AdminSeeder::class);
    }

    private function operation(User $user, Customer $customer, string $type, float $amount, $at): void
    {
        $amount = number_format($amount, 2, '.', '');
        $transaction = Transaction::factory()->for($customer)->{$type}($amount)->create([
            'shop_id' => $customer->shop_id, 'created_by' => $user->id, 'occurred_at' => $at,
        ]);
        $this->log($user, 'created', 'transaction', $transaction->id,
            ['customer' => $customer->name, 'type' => $type, 'amount' => $amount], $at);
    }

    private function log(User $user, string $action, string $subject, int $id, array $properties, $at): void
    {
        ActivityLog::create([
            'shop_id' => $user->shop_id, 'user_id' => $user->id, 'action' => $action,
            'subject_type' => $subject, 'subject_id' => $id, 'properties' => $properties, 'created_at' => $at,
        ]);
    }
}
