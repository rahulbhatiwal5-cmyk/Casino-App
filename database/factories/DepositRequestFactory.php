<?php

namespace Database\Factories;

use App\Enums\DepositStatus;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepositRequest>
 */
class DepositRequestFactory extends Factory
{
    /**
     * Define the model's default state: a pending request.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => fake()->numberBetween(1, 50) * 100,
            'utr' => fake()->unique()->numerify('############'),
            'status' => DepositStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DepositStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
