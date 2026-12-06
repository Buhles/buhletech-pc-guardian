<?php

namespace Database\Factories;

use App\Enums\ActivityStatus;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['network', 'datetime', 'maintenance', 'power', 'reports']),
            'description' => fake()->sentence(4),
            'status' => ActivityStatus::Success,
            'result' => fake()->sentence(),
            'output_file' => null,
            'finished_at' => now(),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => ActivityStatus::Failed,
            'result' => 'Something went wrong.',
        ]);
    }

    public function running(string $outputFile = 'maintenance/task.log'): static
    {
        return $this->state(fn (): array => [
            'category' => 'maintenance',
            'status' => ActivityStatus::Running,
            'result' => null,
            'output_file' => $outputFile,
            'finished_at' => null,
        ]);
    }
}
