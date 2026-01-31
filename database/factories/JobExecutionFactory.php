<?php

namespace Database\Factories;

use App\Enums\JobExecutionStatus;
use App\Models\JobExecution;
use App\Models\WorkflowJob;
use App\Models\WorkflowRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\JobExecution>
 */
class JobExecutionFactory extends Factory
{
    protected $model = JobExecution::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workflow_run_id' => WorkflowRun::factory(),
            'workflow_job_id' => WorkflowJob::factory(),
            'status' => JobExecutionStatus::Pending,
            'attempt' => 1,
            'input' => [],
            'output' => null,
            'queued_at' => null,
            'started_at' => null,
            'completed_at' => null,
            'duration_ms' => null,
            'error_message' => null,
            'error_trace' => null,
            'worker_id' => null,
        ];
    }

    /**
     * Indicate that the execution is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobExecutionStatus::Pending,
        ]);
    }

    /**
     * Indicate that the execution is queued.
     */
    public function queued(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobExecutionStatus::Queued,
            'queued_at' => now(),
        ]);
    }

    /**
     * Indicate that the execution is running.
     */
    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobExecutionStatus::Running,
            'queued_at' => now()->subSeconds(5),
            'started_at' => now(),
        ]);
    }

    /**
     * Indicate that the execution is completed.
     */
    public function completed(array $output = []): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobExecutionStatus::Completed,
            'queued_at' => now()->subSeconds(10),
            'started_at' => now()->subSeconds(5),
            'completed_at' => now(),
            'duration_ms' => 5000,
            'output' => $output,
        ]);
    }

    /**
     * Indicate that the execution is failed.
     */
    public function failed(string $message = 'Test error'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobExecutionStatus::Failed,
            'queued_at' => now()->subSeconds(10),
            'started_at' => now()->subSeconds(5),
            'completed_at' => now(),
            'duration_ms' => 5000,
            'error_message' => $message,
            'error_trace' => ['trace' => 'test'],
        ]);
    }

    /**
     * Indicate that the execution is skipped.
     */
    public function skipped(string $reason = 'Conditions not met'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => JobExecutionStatus::Skipped,
            'completed_at' => now(),
            'error_message' => $reason,
        ]);
    }

    /**
     * Set the attempt number.
     */
    public function attempt(int $attempt): static
    {
        return $this->state(fn (array $attributes) => [
            'attempt' => $attempt,
        ]);
    }

    /**
     * Set the input data.
     */
    public function withInput(array $input): static
    {
        return $this->state(fn (array $attributes) => [
            'input' => $input,
        ]);
    }
}
