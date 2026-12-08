<?php

namespace App\Actions\Fortify;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered shop owner.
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
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        // The shop starts in the language the owner used to sign up
        $locale = in_array(app()->getLocale(), SetLocale::SUPPORTED, true)
            ? app()->getLocale()
            : 'fr';

        return User::create([
            'name' => $input['name'],
            'shop_name' => $input['shop_name'],
            'locale' => $locale,
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }
}