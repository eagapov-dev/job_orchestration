<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\JobExecution;

interface JobHandlerInterface
{
    /**
     * Execute the job logic.
     *
     * @param JobExecution $execution Current execution instance
     * @param array $context Workflow context (accumulated data)
     * @return array Output data to merge into context
     * @throws \Throwable On failure
     */
    public function handle(JobExecution $execution, array $context): array;

    /**
     * Called before job execution starts.
     * Can be used for setup, validation, etc.
     */
    public function beforeExecute(JobExecution $execution, array $context): void;

    /**
     * Called after successful job execution.
     * Can be used for cleanup, notifications, etc.
     */
    public function afterExecute(JobExecution $execution, array $output): void;

    /**
     * Called when job execution fails.
     * Can be used for cleanup, error reporting, etc.
     *
     * @return bool True if error was handled and job should not retry
     */
    public function onFailure(JobExecution $execution, \Throwable $exception): bool;

    /**
     * Get the timeout for this job in seconds.
     * Returns null to use the default from job configuration.
     */
    public function getTimeout(): ?int;

    /**
     * Get the queue name this job should run on.
     * Returns null for the default queue.
     */
    public function getQueue(): ?string;
}
