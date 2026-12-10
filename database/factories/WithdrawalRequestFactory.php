<?php

namespace Database\Factories;

use App\Enums\WithdrawalMethod;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WithdrawalRequest>
 */
class WithdrawalRequestFactory extends Factory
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
            'tax_amount' => fn (array $attributes): int => WithdrawalRequest::taxFor($attributes['amount']),
            'payout_amount' => fn (array $attributes): int => $attributes['amount'] - WithdrawalRequest::taxFor($attributes['amount']),
            'method' => WithdrawalMethod::Upi,
            'upi_id' => fake()->userName().'@demo',
            'status' => WithdrawalStatus::Pending,
        ];
    }

    /**
     * A request to be paid into a bank account instead of a UPI ID.
     */
    public function toBank(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => WithdrawalMethod::Bank,
            'upi_id' => null,
            'bank_account_name' => fake()->name(),
            'bank_account_number' => fake()->numerify('############'),
            'bank_ifsc' => 'DEMO0'.fake()->numerify('######'),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WithdrawalStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }
}
