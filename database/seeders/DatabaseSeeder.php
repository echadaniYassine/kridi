<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo shop with fake customers. Login: demo@kridi.test / password
     */
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Démo',
            'shop_name' => 'Épicerie Démo',
            'email' => 'demo@kridi.test',
        ]);

        Customer::factory(25)->for($owner)->create();
    }
}