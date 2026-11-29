<?php

namespace Database\Factories;

use App\Enums\ProblemReportCategory;
use App\Enums\ProblemReportStatus;
use App\Models\ProblemReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemReport>
 */
class ProblemReportFactory extends Factory
{
    /**
     * Define the model's default state: an open report.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category' => fake()->randomElement(ProblemReportCategory::cases()),
            'message' => fake()->sentence(12),
            'status' => ProblemReportStatus::Open,
        ];
    }

    public function resolved(?string $adminReply = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProblemReportStatus::Resolved,
            'admin_reply' => $adminReply,
            'resolved_at' => now(),
        ]);
    }
}
