<?php

namespace Database\Factories;

use App\Enums\ReferralRewardReason;
use App\Models\ReferralReward;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralReward>
 */
class ReferralRewardFactory extends Factory
{
    /**
     * Define the model's default state: an unclaimed sign-up reward.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'invited_player_id' => User::factory(),
            'reason' => ReferralRewardReason::Signup,
            'amount' => 10,
            'description' => fake()->firstName().' joined with your invite link',
        ];
    }

    public function firstDeposit(): static
    {
        return $this->state(fn (array $attributes) => [
            'reason' => ReferralRewardReason::FirstDeposit,
            'amount' => fake()->numberBetween(1, 50) * 20,
            'description' => '20% of '.fake()->firstName()."'s first deposit",
        ]);
    }

    public function claimed(): static
    {
        return $this->state(fn (array $attributes) => [
            'claimed_at' => now(),
        ]);
    }
}
