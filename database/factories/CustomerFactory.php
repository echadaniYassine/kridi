<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Fake customers only. Never put real customer data in seeders.
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => fn () => (string) Str::uuid7(),
            'shop_id' => Shop::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'name' => fn (array $attributes) => $attributes['first_name'].' '.$attributes['last_name'],
            'phone' => '2126'.fake()->unique()->numerify('########'),
            'address' => fake()->optional(0.7)->streetAddress(),
            'note' => fake()->optional(0.3)->sentence(4),
        ];
    }

    /** Tests often pass only `name`: keep first and last name in line with it. */
    public function configure(): static
    {
        return $this->afterMaking(function (Customer $customer) {
            if ($customer->name !== trim($customer->first_name.' '.$customer->last_name)) {
                $parts = preg_split('/\s+/u', trim((string) $customer->name), 2);
                $customer->first_name = $parts[0];
                $customer->last_name = $parts[1] ?? null;
            }
        });
    }
}
