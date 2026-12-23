<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => fn () => (string) Str::uuid7(),
            'customer_id' => Customer::factory(),
            'type' => fake()->randomElement([TransactionType::Credit, TransactionType::Credit, TransactionType::Payment]),
            'amount' => fake()->randomFloat(2, 5, 400),
            'note' => fake()->optional(0.4)->words(3, true),
            // this month only: an older unpaid credit would block the client (monthly rule)
            'occurred_at' => fake()->dateTimeBetween(now()->startOfMonth(), now()),
        ];
    }

    public function credit(string $amount): static
    {
        return $this->state(['type' => TransactionType::Credit, 'amount' => $amount]);
    }

    public function payment(string $amount): static
    {
        return $this->state(['type' => TransactionType::Payment, 'amount' => $amount]);
    }
}
