<?php

namespace Database\Seeders;

use App\Enums\BusinessType;
use App\Enums\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Your own admin account, from ADMIN_EMAIL and ADMIN_PASSWORD in .env (never written in the code,
 * which is on GitHub). Run alone with: php artisan db:seed --class=AdminSeeder
 * Running it again sets the password back to the one in .env.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('kridi.admin_email');
        $password = config('kridi.admin_password');

        if (! $email || ! $password) {
            $this->command?->warn('No admin account: set ADMIN_EMAIL and ADMIN_PASSWORD in .env.');

            return;
        }

        // there is only ever one admin
        User::query()->where('is_admin', true)->where('email', '!=', $email)->update(['is_admin' => false]);

        $user = User::query()->firstWhere('email', $email) ?? new User;

        if (! $user->exists) {
            // its own shop, with no end date: the admin is never locked out
            $shop = Shop::query()->create(['name' => 'Administration Kridi', 'business_type' => BusinessType::Other]);
            $user->forceFill(['shop_id' => $shop->id, 'role' => Role::Owner, 'name' => 'Admin', 'locale' => 'fr', 'email' => $email]);
        }

        $user->forceFill(['password' => $password, 'is_admin' => true, 'email_verified_at' => now(), 'disabled_at' => null])->save();
        $this->command?->info("Admin account ready: {$email}");
    }
}
