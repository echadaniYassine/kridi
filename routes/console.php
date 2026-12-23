<?php

use App\Models\Customer;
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
