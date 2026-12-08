<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo shop with fake customers and transactions. Login: demo@kridi.test / password
     */
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Démo',
            'shop_name' => 'Épicerie Démo',
            'email' => 'demo@kridi.test',
        ]);

        Customer::factory(25)->for($owner)->create()->each(function (Customer $customer) use ($owner) {
            Transaction::factory(fake()->numberBetween(0, 12))
                ->for($customer)
                ->create(['user_id' => $owner->id]); // model events are off while seeding
        });
    }
}