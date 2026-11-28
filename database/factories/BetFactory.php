<?php

namespace Database\Factories;

use App\Enums\Symbol;
use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bet>
 */
class BetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => Round::factory(),
            'user_id' => User::factory(),
            'symbol' => fake()->randomElement(Symbol::cases()),
            'amount' => fake()->numberBetween(1, 50) * 10,
        ];
    }
}
