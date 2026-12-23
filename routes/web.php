<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuaranteeController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// Language switch (French / Arabic), for guests and logged-in owners
Route::post('/locale', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'in:'.implode(',', SetLocale::SUPPORTED)],
    ]);

    $request->session()->put('locale', $validated['locale']);
    $request->user()?->update(['locale' => $validated['locale']]);

    return back();
})->name('locale');

// Customer's private statement link: no account needed, the long random token is the key
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/s/{token}', [StatementController::class, 'publicShow'])->name('statement.public');
    Route::get('/s/{token}/pdf', [StatementController::class, 'publicPdf'])->name('statement.public.pdf');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::get('/guarantees', [GuaranteeController::class, 'index'])->name('guarantees.index');
    Route::get('/customers/{customer}/guarantees/create', [GuaranteeController::class, 'create'])->name('customers.guarantees.create');
    Route::post('/customers/{customer}/guarantees', [GuaranteeController::class, 'store'])->name('customers.guarantees.store');
    Route::get('/guarantees/{guarantee}/photo', [GuaranteeController::class, 'photo'])->name('guarantees.photo');
    Route::patch('/guarantees/{guarantee}/status', [GuaranteeController::class, 'updateStatus'])->name('guarantees.status');
    Route::delete('/guarantees/{guarantee}', [GuaranteeController::class, 'destroy'])->name('guarantees.destroy');
    Route::post('/customers/{customer}/remind', [ReminderController::class, 'store'])
        ->middleware('throttle:30,1')->name('customers.remind');
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::post('/team/members', [TeamController::class, 'storeMember'])->name('team.members.store');
    Route::get('/team/members/{member}', [TeamMemberController::class, 'show'])->name('team.members.show');
    Route::get('/team/members/{member}/report.csv', [TeamMemberController::class, 'csv'])->name('team.members.csv');
    Route::get('/team/members/{member}/report.pdf', [TeamMemberController::class, 'pdf'])->name('team.members.pdf');
    Route::patch('/team/members/{member}/access', [TeamController::class, 'disableMember'])->name('team.members.access');
    Route::put('/team/permissions', [TeamController::class, 'updatePermissions'])->name('team.permissions');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::resource('customers', CustomerController::class);
    Route::resource('customers.transactions', TransactionController::class)
        ->shallow()
        ->except(['index', 'show']);
    Route::get('customers/{customer}/statement', [StatementController::class, 'show'])
        ->name('customers.statement');
    Route::get('customers/{customer}/statement/pdf', [StatementController::class, 'pdf'])
        ->name('customers.statement.pdf');
    Route::post('customers/{customer}/share', [StatementController::class, 'share'])->name('customers.share');
    Route::delete('customers/{customer}/share', [StatementController::class, 'unshare'])->name('customers.unshare');
});
