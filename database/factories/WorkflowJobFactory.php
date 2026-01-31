<?php

namespace Database\Factories;

use App\Enums\RetryStrategy;
use App\Jobs\Handlers\OrderProcessing\ValidateOrder;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkflowJob>
 */
class WorkflowJobFactory extends Factory
{
    protected $model = WorkflowJob::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workflow_id' => Workflow::factory(),
            'name' => $this->faker->unique()->word() . ucfirst($this->faker->word()),
            'handler' => ValidateOrder::class,
            'config' => [],
            'dependencies' => [],
            'conditions' => [],
            'priority' => 0,
            'timeout' => 300,
            'max_retries' => 3,
            'retry_strategy' => RetryStrategy::Exponential->value,
            'retry_delay' => 60,
        ];
    }

    /**
     * Set dependencies for the job.
     */
    public function dependsOn(array $dependencies): static
    {
        return $this->state(fn (array $attributes) => [
            'dependencies' => $dependencies,
        ]);
    }

    /**
     * Set conditions for the job.
     */
    public function withConditions(array $conditions): static
    {
        return $this->state(fn (array $attributes) => [
            'conditions' => $conditions,
        ]);
    }

    /**
     * Set the handler class.
     */
    public function handler(string $handler): static
    {
        return $this->state(fn (array $attributes) => [
            'handler' => $handler,
            'name' => class_basename($handler),
        ]);
    }

    /**
     * Set job priority.
     */
    public function priority(int $priority): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => $priority,
        ]);
    }

    /**
     * Configure retry settings.
     */
    public function retries(int $maxRetries, RetryStrategy $strategy = RetryStrategy::Exponential, int $delay = 60): static
    {
        return $this->state(fn (array $attributes) => [
            'max_retries' => $maxRetries,
            'retry_strategy' => $strategy->value,
            'retry_delay' => $delay,
        ]);
    }

    /**
     * Disable retries for this job.
     */
    public function noRetries(): static
    {
        return $this->retries(0);
    }

    /**
     * Set job config.
     */
    public function withConfig(array $config): static
    {
        return $this->state(fn (array $attributes) => [
            'config' => $config,
        ]);
    }
}
