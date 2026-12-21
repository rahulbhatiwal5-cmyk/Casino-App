<?php

namespace Database\Factories;

use App\Enums\Symbol;
use App\Models\PresetResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PresetResult>
 */
class PresetResultFactory extends Factory
{
    /**
     * The last position handed out, so presets made together still queue in the order they were made.
     */
    protected static int $lastPosition = 0;

    /**
     * Define the model's default state: a waiting preset at the end of the queue.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dice' => array_map(fn (): string => fake()->randomElement(Symbol::cases())->value, range(1, 3)),
            'position' => static::$lastPosition = max(static::$lastPosition + 1, PresetResult::nextPosition()),
        ];
    }

    /**
     * A preset that already decided a round.
     */
    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'used_at' => now(),
        ]);
    }
}
