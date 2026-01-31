<?php

declare(strict_types=1);

namespace App\Jobs\Handlers;

use App\Contracts\JobHandlerInterface;
use App\Models\JobExecution;
use Illuminate\Support\Facades\Log;

abstract class BaseJobHandler implements JobHandlerInterface
{
    /**
     * Custom timeout in seconds (null = use job config).
     */
    protected ?int $timeout = null;

    /**
     * Queue name for this handler.
     */
    protected ?string $queue = null;

    /**
     * Execute the job logic.
     * Implement this in your handler.
     */
    abstract public function handle(JobExecution $execution, array $context): array;

    /**
     * Called before job execution starts.
     */
    public function beforeExecute(JobExecution $execution, array $context): void
    {
        Log::debug('Job starting', [
            'job' => $execution->workflowJob->name,
            'execution_id' => $execution->id,
            'attempt' => $execution->attempt,
        ]);
    }

    /**
     * Called after successful job execution.
     */
    public function afterExecute(JobExecution $execution, array $output): void
    {
        Log::debug('Job completed', [
            'job' => $execution->workflowJob->name,
            'execution_id' => $execution->id,
            'duration_ms' => $execution->duration_ms,
        ]);
    }

    /**
     * Called when job execution fails.
     */
    public function onFailure(JobExecution $execution, \Throwable $exception): bool
    {
        Log::error('Job failed', [
            'job' => $execution->workflowJob->name,
            'execution_id' => $execution->id,
            'error' => $exception->getMessage(),
            'attempt' => $execution->attempt,
        ]);

        // Return false to allow retry if configured
        return false;
    }

    public function getTimeout(): ?int
    {
        return $this->timeout;
    }

    public function getQueue(): ?string
    {
        return $this->queue;
    }

    // ─────────────────────────────────────────────────────────────
    // Helper Methods
    // ─────────────────────────────────────────────────────────────

    /**
     * Get a value from context.
     */
    protected function getFromContext(array $context, string $key, mixed $default = null): mixed
    {
        return data_get($context, $key, $default);
    }

    /**
     * Get job configuration value.
     */
    protected function getConfig(JobExecution $execution, string $key, mixed $default = null): mixed
    {
        return data_get($execution->workflowJob->config, $key, $default);
    }

    /**
     * Log progress for long-running jobs.
     */
    protected function logProgress(JobExecution $execution, int $percent, string $message = ''): void
    {
        Log::info('Job progress', [
            'job' => $execution->workflowJob->name,
            'execution_id' => $execution->id,
            'percent' => $percent,
            'message' => $message,
        ]);
    }
}
