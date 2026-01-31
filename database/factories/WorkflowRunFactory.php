<?php

namespace Database\Factories;

use App\Enums\WorkflowRunStatus;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkflowRun>
 */
class WorkflowRunFactory extends Factory
{
    protected $model = WorkflowRun::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workflow_id' => Workflow::factory(),
            'status' => WorkflowRunStatus::Pending,
            'context' => [],
            'result' => null,
            'started_at' => null,
            'completed_at' => null,
            'retry_count' => 0,
            'error_message' => null,
            'triggered_by' => 'test',
        ];
    }

    /**
     * Indicate that the run is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkflowRunStatus::Pending,
        ]);
    }

    /**
     * Indicate that the run is running.
     */
    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkflowRunStatus::Running,
            'started_at' => now(),
        ]);
    }

    /**
     * Indicate that the run is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkflowRunStatus::Completed,
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
        ]);
    }

    /**
     * Indicate that the run is failed.
     */
    public function failed(string $message = 'Test failure'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkflowRunStatus::Failed,
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
            'error_message' => $message,
        ]);
    }

    /**
     * Indicate that the run is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkflowRunStatus::Cancelled,
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
            'error_message' => 'Cancelled by user',
        ]);
    }

    /**
     * Set the run context.
     */
    public function withContext(array $context): static
    {
        return $this->state(fn (array $attributes) => [
            'context' => $context,
        ]);
    }

    /**
     * Set the triggered by source.
     */
    public function triggeredBy(string $source): static
    {
        return $this->state(fn (array $attributes) => [
            'triggered_by' => $source,
        ]);
    }
}
