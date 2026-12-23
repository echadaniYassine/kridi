<?php

namespace App\Http\Controllers;

use App\Enums\BusinessType;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.edit', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'shop_name' => [Rule::requiredIf($user->isOwner()), 'nullable', 'string', 'max:120'],
            'business_type' => ['nullable', Rule::enum(BusinessType::class)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
        ]);

        $user->update(Arr::except($data, ['shop_name', 'business_type']));
        if ($user->isOwner()) {
            $user->shop->update(array_filter([
                'name' => $data['shop_name'],
                'business_type' => $data['business_type'] ?? null,
            ]));
        }
        $request->session()->put('locale', $data['locale']);

        return back()->with('status', __('Réglages enregistrés.', [], $data['locale']));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        // separate error bag, so password errors show under the password form only
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]); // hashed by the model cast

        return back()->with('status', __('Mot de passe modifié.'));
    }
}
