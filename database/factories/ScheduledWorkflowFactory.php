<?php

namespace Database\Factories;

use App\Models\ScheduledWorkflow;
use App\Models\Workflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ScheduledWorkflow>
 */
class ScheduledWorkflowFactory extends Factory
{
    protected $model = ScheduledWorkflow::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workflow_id' => Workflow::factory(),
            'cron_expression' => '0 * * * *', // Every hour
            'context' => [],
            'description' => $this->faker->sentence(),
            'is_active' => true,
            'last_run_at' => null,
            'next_run_at' => now()->addHour(),
            'run_count' => 0,
        ];
    }

    /**
     * Indicate that the schedule is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Set a specific cron expression.
     */
    public function cron(string $expression): static
    {
        return $this->state(fn (array $attributes) => [
            'cron_expression' => $expression,
        ]);
    }

    /**
     * Schedule to run every minute.
     */
    public function everyMinute(): static
    {
        return $this->cron('* * * * *');
    }

    /**
     * Schedule to run every 5 minutes.
     */
    public function everyFiveMinutes(): static
    {
        return $this->cron('*/5 * * * *');
    }

    /**
     * Schedule to run daily.
     */
    public function daily(): static
    {
        return $this->cron('0 0 * * *');
    }

    /**
     * Set the context for scheduled runs.
     */
    public function withContext(array $context): static
    {
        return $this->state(fn (array $attributes) => [
            'context' => $context,
        ]);
    }

    /**
     * Set the run count.
     */
    public function withRunCount(int $count): static
    {
        return $this->state(fn (array $attributes) => [
            'run_count' => $count,
            'last_run_at' => $count > 0 ? now()->subHours($count) : null,
        ]);
    }
}
