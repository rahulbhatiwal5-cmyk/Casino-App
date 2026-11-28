<?php

namespace Database\Factories;

use App\Enums\RoundStatus;
use App\Models\Round;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Round>
 */
class RoundFactory extends Factory
{
    /**
     * Define the model's default state: a 60 second round that finished a while ago.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => RoundStatus::Open,
            ...$this->timeline(now()->startOfSecond()->subMinutes(fake()->unique()->numberBetween(10, 100_000))),
        ];
    }

    /**
     * A round whose countdown starts at the given moment.
     */
    public function startingAt(CarbonInterface $startsAt): static
    {
        return $this->state(fn (array $attributes) => $this->timeline($startsAt));
    }

    /**
     * A round whose dice were already rolled.
     *
     * @param  list<string>  $dice
     */
    public function settled(array $dice = ['taj', 'taj', 'flag']): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RoundStatus::Settled,
            'dice' => $dice,
            'settled_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function timeline(CarbonInterface $startsAt): array
    {
        return [
            'starts_at' => $startsAt->copy(),
            'betting_closes_at' => $startsAt->copy()->addSeconds(55),
            'rolls_at' => $startsAt->copy()->addSeconds(58),
            'result_at' => $startsAt->copy()->addSeconds(60),
            'ends_at' => $startsAt->copy()->addSeconds(63),
        ];
    }
}
