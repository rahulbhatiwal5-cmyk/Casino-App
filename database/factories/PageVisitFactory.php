<?php

namespace Database\Factories;

use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageVisit>
 */
class PageVisitFactory extends Factory
{
    /**
     * Define the model's default state: a guest opening the game page just now.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page' => 'jhindi-mindi',
            'user_id' => null,
            'visitor_key' => 'guest:'.hash('sha256', fake()->uuid()),
            'visited_at' => now(),
        ];
    }

    public function byPlayer(User $player): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $player->id,
            'visitor_key' => 'user:'.$player->id,
        ]);
    }
}
