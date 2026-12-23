<?php

namespace Database\Factories;

use App\Enums\BusinessType;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fake shops only.
 *
 * @extends Factory<Shop>
 */
class ShopFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'business_type' => fake()->randomElement(BusinessType::cases()),
            'phone' => null,
            'address' => null,
        ];
    }
}
