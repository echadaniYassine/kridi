<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// Language switch (French / Arabic), for guests and logged-in owners
Route::post('/locale', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'in:' . implode(',', SetLocale::SUPPORTED)],
    ]);

    $request->session()->put('locale', $validated['locale']);
    $request->user()?->update(['locale' => $validated['locale']]);

    return back();
})->name('locale');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/profile', [\App\Http\Controllers\SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [\App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::resource('customers', \App\Http\Controllers\CustomerController::class);
    Route::resource('customers.transactions', \App\Http\Controllers\TransactionController::class)
        ->shallow()
        ->except(['index', 'show']);
    Route::get('customers/{customer}/statement', [\App\Http\Controllers\StatementController::class, 'show'])
        ->name('customers.statement');
    Route::get('customers/{customer}/statement/pdf', [\App\Http\Controllers\StatementController::class, 'pdf'])
        ->name('customers.statement.pdf');
});
