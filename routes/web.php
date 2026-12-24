<?php

use App\Http\Controllers\AdminOverviewController;
use App\Http\Controllers\AdminShopController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\EnsurePlatformAdmin;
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
    Route::view('/offline', 'offline')->name('offline');
    Route::get('/subscription', fn () => auth()->user()->shop->isActive() ? redirect()->route('dashboard') : view('subscription'))->name('subscription.ended');
    Route::get('/sync/snapshot', [SyncController::class, 'snapshot'])->middleware('throttle:60,1')->name('sync.snapshot');
    Route::post('/sync', [SyncController::class, 'push'])->middleware('throttle:30,1')->name('sync.push');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/customers/{customer}/remind', [ReminderController::class, 'store'])
        ->middleware('throttle:30,1')->name('customers.remind');
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::post('/team/members', [TeamController::class, 'storeMember'])->name('team.members.store');
    Route::get('/team/members/{member}', [TeamMemberController::class, 'show'])->name('team.members.show');
    Route::get('/team/members/{member}/report.csv', [TeamMemberController::class, 'csv'])->name('team.members.csv');
    Route::get('/team/members/{member}/report.pdf', [TeamMemberController::class, 'pdf'])->name('team.members.pdf');
    Route::patch('/team/members/{member}', [TeamController::class, 'updateMember'])->name('team.members.update');
    Route::patch('/team/members/{member}/password', [TeamController::class, 'resetMemberPassword'])->name('team.members.password');
    Route::patch('/team/members/{member}/access', [TeamController::class, 'disableMember'])->name('team.members.access');
    Route::put('/team/members/{member}/permissions', [TeamController::class, 'updatePermissions'])->name('team.members.permissions');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::resource('customers', CustomerController::class);
    Route::get('customers/{customer}/receipts/{receipt}/pdf', [ReceiptController::class, 'pdf'])->name('customers.receipts.pdf');
    Route::post('customers/{customer}/unlock', [CustomerController::class, 'unlock'])->name('customers.unlock');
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

// Platform admin (you): shops and their cash subscriptions. 404 for everyone else.
Route::middleware(['auth', EnsurePlatformAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminOverviewController::class)->name('home');
    Route::get('/shops', [AdminShopController::class, 'index'])->name('shops.index');
    Route::put('/users/{user}/permissions', [AdminUserController::class, 'permissions'])->name('users.permissions');
    Route::patch('/users/{user}/password', [AdminUserController::class, 'password'])->name('users.password');
    Route::post('/shops/{shop}/payments', [AdminShopController::class, 'recordPayment'])->name('shops.payments.store');
    Route::patch('/shops/{shop}/suspension', [AdminShopController::class, 'suspension'])->name('shops.suspension');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/access', [AdminUserController::class, 'access'])->name('users.access');
    Route::delete('/users/{user}/sessions', [AdminUserController::class, 'logout'])->name('users.logout');
});
