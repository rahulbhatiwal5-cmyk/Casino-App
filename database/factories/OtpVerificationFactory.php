<?php

namespace Database\Factories;

use App\Enums\OtpPurpose;
use App\Models\OtpVerification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OtpVerification>
 */
class OtpVerificationFactory extends Factory
{
    /**
     * Define the model's default state: a fresh sign-up OTP "1234" that nobody has verified.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'country_code' => '+91',
            'mobile' => fake()->numerify('9#########'),
            'purpose' => OtpPurpose::Register,
            'code' => '1234',
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'verified_at' => null,
            'ip_address' => fake()->ipv4(),
        ];
    }

    /**
     * An OTP whose time ran out.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    /**
     * An OTP that was guessed wrong too many times.
     */
    public function withoutAttemptsLeft(): static
    {
        return $this->state(fn (array $attributes) => [
            'attempts' => OtpVerification::MAX_ATTEMPTS,
        ]);
    }
}
