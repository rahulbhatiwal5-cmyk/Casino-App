<?php

namespace Database\Factories;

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
     * One shared hash of a random, never-revealed password for every bot (hashing 90 passwords is slow).
     */
    protected static ?string $botPassword;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'country_code' => '+91',
            'mobile' => fake()->unique()->numerify('9#########'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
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

    /**
     * A player with coins in their wallet.
     */
    public function withBalance(int $balance): static
    {
        return $this->state(fn (array $attributes) => [
            'balance' => $balance,
        ]);
    }

    /**
     * A player who still has to bet this much before they can withdraw.
     */
    public function withWagering(int $wageringRemaining): static
    {
        return $this->state(fn (array $attributes) => [
            'wagering_remaining' => $wageringRemaining,
        ]);
    }

    /**
     * An admin who can open the /admin panel.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
        ]);
    }

    /**
     * A simulated bot player. Bots have no mobile number and an unknown random password.
     */
    public function bot(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_bot' => true,
            'mobile' => null,
            'email' => 'bot-'.Str::uuid().'@bots.invalid',
            'password' => static::$botPassword ??= Hash::make(Str::random(40)),
            'remember_token' => null,
            'balance' => config('game.bots.starting_balance'),
        ]);
    }

    /**
     * A bot switched off in the admin panel.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
