<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'shop_id' => Shop::factory(),
            'role' => Role::Owner,
            'locale' => 'fr',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /** A cashier (staff) account instead of the owner. */
    public function cashier(): static
    {
        return $this->state(['role' => Role::Cashier]);
    }

    /** Owner of a new shop with this name. */
    public function withShopName(string $name): static
    {
        return $this->for(Shop::factory()->state(['name' => $name]));
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
