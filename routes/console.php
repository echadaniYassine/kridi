<?php

use App\Models\Customer;
use App\Models\User;
use App\Support\MonthlyReceipts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Build the monthly receipts for existing data (run once after the upgrade; safe to run again)
Artisan::command('kridi:receipts', function () {
    $count = 0;
    Customer::withoutGlobalScopes()->whereNull('deleted_at')->orderBy('id')
        ->chunkById(200, function ($customers) use (&$count) {
            foreach ($customers as $customer) {
                MonthlyReceipts::sync($customer);
                $count++;
            }
        });
    $this->info("Receipts checked for {$count} clients.");
})->purpose('Create the monthly receipts of every fully paid month');

// Daily database copy (needs `php artisan schedule:run` every minute, or run kridi:backup daily directly)
Schedule::command('kridi:backup')->dailyAt('03:00');

// Make an existing account the platform admin (the person who sells Kridi and records payments)
Artisan::command('kridi:make-admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error('No account with this e-mail.');

        return 1;
    }
    $user->forceFill(['is_admin' => true])->save();
    $this->info("{$email} is now admin. Turn on two-step login in Réglages, then open /admin/shops.");
})->purpose('Give an account access to the platform admin area');
