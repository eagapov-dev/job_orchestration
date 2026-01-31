<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\JobExecution;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessWorkflowJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted.
     * (Actual retry logic is handled by WorkflowExecutor)
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout;

    /**
     * Delete the job if its models no longer exist.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly JobExecution $execution
    ) {
        $this->timeout = $execution->workflowJob->timeout ?? 300;
    }

    public function handle(WorkflowExecutor $executor): void
    {
        $executor->executeJob($this->execution);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return [
            'workflow:' . $this->execution->workflowRun->workflow_id,
            'run:' . $this->execution->workflow_run_id,
            'job:' . $this->execution->workflowJob->name,
        ];
    }

    /**
     * Calculate the number of seconds to wait before retrying the job.
     * (Handled by WorkflowExecutor, but keeping for queue middleware)
     */
    public function backoff(): array
    {
        return [60, 120, 300];
    }

    /**
     * Determine the middleware the job should pass through.
     */
    public function middleware(): array
    {
        return [
            // Add rate limiting, throttling, etc. if needed
        ];
    }

    /**
     * Handle a job failure.
     * (Actual failure handling is done in WorkflowExecutor)
     */
    public function failed(\Throwable $exception): void
    {
        // Log is already done in WorkflowExecutor
    }
}
