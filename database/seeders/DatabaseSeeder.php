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

        Customer::factory(25)->for($shop)->create()->each(function (Customer $customer) use ($shop, $owner, $cashier) {
            Transaction::factory(fake()->numberBetween(0, 12))
                ->for($customer)
                ->create(fn () => [ // model events are off while seeding
                    'shop_id' => $shop->id,
                    'created_by' => fake()->randomElement([$owner->id, $cashier->id]),
                ]);
        });
    }
}
