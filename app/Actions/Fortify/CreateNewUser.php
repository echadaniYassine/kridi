<?php

namespace App\Actions\Fortify;

use App\Enums\BusinessType;
use App\Enums\Role;
use App\Http\Middleware\SetLocale;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Sign-up creates the shop and its owner together.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'shop_name' => ['required', 'string', 'max:120'],
            'business_type' => ['required', Rule::enum(BusinessType::class)],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        // The account starts in the language the owner used to sign up
        $locale = in_array(app()->getLocale(), SetLocale::SUPPORTED, true)
            ? app()->getLocale()
            : 'fr';

        return DB::transaction(function () use ($input, $locale) {
            $shop = Shop::create([
                'name' => $input['shop_name'],
                'business_type' => BusinessType::from($input['business_type']),
            ]);
            $shop->forceFill(['paid_until' => today()->addDays(Shop::TRIAL_DAYS)->toDateString()])->save();

            $user = new User([
                'name' => $input['name'],
                'locale' => $locale,
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]);
            // shop and role are never mass-assigned
            $user->shop()->associate($shop);
            $user->role = Role::Owner;
            $user->save();

            return $user;
        });
    }
}
