<?php

declare(strict_types=1);

namespace App\Services\Execution;

use App\Contracts\JobHandlerInterface;
use App\Enums\JobExecutionStatus;
use App\Enums\WorkflowRunStatus;
use App\Jobs\ProcessWorkflowJob;
use App\Models\JobExecution;
use App\Models\Workflow;
use App\Models\WorkflowEvent;
use App\Models\WorkflowRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WorkflowExecutor
{
    public function __construct(
        private readonly LockManager $lockManager,
    ) {}

    // ─────────────────────────────────────────────────────────────
    // Workflow Lifecycle
    // ─────────────────────────────────────────────────────────────

    /**
     * Start a new workflow run.
     */
    public function start(
        Workflow $workflow,
        array $context = [],
        string $triggeredBy = 'api'
    ): WorkflowRun {
        // Merge with default context
        $context = array_merge($workflow->default_context ?? [], $context);

        // Create workflow run
        $run = WorkflowRun::create([
            'workflow_id' => $workflow->id,
            'status' => WorkflowRunStatus::Pending,
            'context' => $context,
            'triggered_by' => $triggeredBy,
        ]);

        // Record event
        WorkflowEvent::recordWorkflowStarted($run);

        // Transition to running and dispatch initial jobs
        $run->transitionTo(WorkflowRunStatus::Running);
        $this->dispatchReadyJobs($run);

        return $run->fresh(['jobExecutions', 'workflow.jobs']);
    }

    /**
     * Continue execution after a job completes.
     */
    public function continue(WorkflowRun $run): void
    {
        // Refresh to get latest state
        $run->refresh();

        // Skip if not in running state
        if ($run->status !== WorkflowRunStatus::Running) {
            return;
        }

        // Check completion
        if ($run->isComplete()) {
            $this->completeWorkflow($run);
            return;
        }

        // Check for fatal failures
        if ($run->hasFatalFailure()) {
            $this->failWorkflow($run, 'Job failed after exhausting all retries');
            return;
        }

        // Dispatch next batch of ready jobs
        $this->dispatchReadyJobs($run);
    }

    /**
     * Cancel a running workflow.
     */
    public function cancel(WorkflowRun $run, string $reason = 'Cancelled by user'): void
    {
        DB::transaction(function () use ($run, $reason) {
            // Cancel all pending/queued executions
            $run->jobExecutions()
                ->whereIn('status', [
                    JobExecutionStatus::Pending,
                    JobExecutionStatus::Queued,
                ])
                ->each(fn (JobExecution $exec) => $exec->markAsCancelled());

            // Update workflow run
            $run->error_message = $reason;
            $run->transitionTo(WorkflowRunStatus::Cancelled);

            WorkflowEvent::record($run, WorkflowEvent::TYPE_WORKFLOW_CANCELLED, [
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Retry a failed workflow from the failed job.
     */
    public function retry(WorkflowRun $run): void
    {
        if ($run->status !== WorkflowRunStatus::Failed) {
            throw new \InvalidArgumentException('Can only retry failed workflows');
        }

        DB::transaction(function () use ($run) {
            // Reset failed jobs to pending
            $run->jobExecutions()
                ->where('status', JobExecutionStatus::Failed)
                ->each(function (JobExecution $exec) {
                    $exec->createRetry();
                });

            // Increment retry count
            $run->retry_count++;
            $run->error_message = null;
            $run->status = WorkflowRunStatus::Running;
            $run->save();

            $this->dispatchReadyJobs($run);
        });
    }

    // ─────────────────────────────────────────────────────────────
    // Job Execution
    // ─────────────────────────────────────────────────────────────

    /**
     * Execute a single job (called by queue worker).
     */
    public function executeJob(JobExecution $execution): void
    {
        $job = $execution->workflowJob;
        $run = $execution->workflowRun;

        // Acquire lock to prevent duplicate execution
        $lockKey = "job_execution:{$execution->id}";
        
        if (!$this->lockManager->acquire($lockKey, 60)) {
            Log::warning('Could not acquire lock for job execution', [
                'execution_id' => $execution->id,
            ]);
            return;
        }

        try {
            // Check if already processed
            if ($execution->status->isTerminal()) {
                return;
            }

            // Check conditions
            if (!$job->shouldExecute($run->context ?? [])) {
                $execution->markAsSkipped('Conditions not met');
                WorkflowEvent::record(
                    $run,
                    WorkflowEvent::TYPE_JOB_SKIPPED,
                    ['reason' => 'Conditions not met'],
                    $execution
                );
                $this->continue($run);
                return;
            }

            // Mark as running
            $execution->markAsRunning();
            WorkflowEvent::recordJobStarted($execution);

            // Resolve and execute handler
            /** @var JobHandlerInterface $handler */
            $handler = $job->resolveHandler();
            
            // Before hook
            $handler->beforeExecute($execution, $run->context ?? []);

            // Execute with timeout
            $output = $this->executeWithTimeout(
                fn () => $handler->handle($execution, $run->context ?? []),
                $handler->getTimeout() ?? $job->timeout
            );

            // Mark as completed
            $execution->markAsCompleted($output);
            WorkflowEvent::recordJobCompleted($execution);

            // After hook
            $handler->afterExecute($execution, $output);

            // Update context with output
            if (!empty($output)) {
                $run->updateContext([$job->name => $output]);
            }

            // Continue workflow
            $this->continue($run);

        } catch (\Throwable $e) {
            $this->handleJobFailure($execution, $e);
        } finally {
            $this->lockManager->release($lockKey);
        }
    }

    private function handleJobFailure(JobExecution $execution, \Throwable $e): void
    {
        $job = $execution->workflowJob;
        $run = $execution->workflowRun;

        // Let handler try to handle the error
        $handler = $job->resolveHandler();
        $errorHandled = $handler->onFailure($execution, $e);

        // Mark execution as failed
        $execution->markAsFailed(
            $e->getMessage(),
            [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => array_slice($e->getTrace(), 0, 10),
            ]
        );

        WorkflowEvent::recordJobFailed($execution);

        // Check if can retry
        if (!$errorHandled && $execution->canRetry()) {
            $retryExecution = $execution->createRetry();
            $delay = $execution->getRetryDelay();

            WorkflowEvent::record(
                $run,
                WorkflowEvent::TYPE_JOB_RETRYING,
                [
                    'attempt' => $retryExecution->attempt,
                    'delay_seconds' => $delay,
                ],
                $retryExecution
            );

            // Dispatch retry with delay
            ProcessWorkflowJob::dispatch($retryExecution)
                ->delay(now()->addSeconds($delay));

        } else {
            // No more retries, continue workflow (will check for fatal failure)
            $this->continue($run);
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Helper Methods
    // ─────────────────────────────────────────────────────────────

    private function dispatchReadyJobs(WorkflowRun $run): void
    {
        // Refresh to get latest state
        $run->load('jobExecutions.workflowJob', 'workflow.jobs');

        $readyJobs = $run->getReadyJobs();

        Log::debug('Ready jobs to dispatch', [
            'run_id' => $run->id,
            'ready_jobs' => $readyJobs->pluck('name')->toArray(),
        ]);

        foreach ($readyJobs as $job) {
            // Check if already has a pending/running execution
            $existingExecution = $run->jobExecutions
                ->where('workflow_job_id', $job->id)
                ->filter(fn ($e) => in_array($e->status, [
                    JobExecutionStatus::Pending,
                    JobExecutionStatus::Queued,
                    JobExecutionStatus::Running,
                ]))
                ->first();

            if ($existingExecution) {
                Log::debug('Job already has execution', ['job' => $job->name, 'status' => $existingExecution->status->value]);
                continue;
            }

            // Create new execution
            $execution = JobExecution::create([
                'workflow_run_id' => $run->id,
                'workflow_job_id' => $job->id,
                'status' => JobExecutionStatus::Pending,
                'attempt' => 1,
                'input' => $run->context,
            ]);

            // Mark as queued and dispatch
            $execution->markAsQueued();
            
            WorkflowEvent::record(
                $run,
                WorkflowEvent::TYPE_JOB_QUEUED,
                ['job_name' => $job->name],
                $execution
            );

            // Dispatch to queue
            $handler = $job->resolveHandler();
            $queue = $handler->getQueue() ?? config('orchestrator.default_queue', 'default');

            ProcessWorkflowJob::dispatch($execution)->onQueue($queue);
        }
    }

    private function completeWorkflow(WorkflowRun $run): void
    {
        // Gather all job outputs as result
        $result = [];
        foreach ($run->jobExecutions as $execution) {
            if ($execution->output) {
                $result[$execution->workflowJob->name] = $execution->output;
            }
        }

        $run->result = $result;
        $run->transitionTo(WorkflowRunStatus::Completed);

        WorkflowEvent::recordWorkflowCompleted($run);
    }

    private function failWorkflow(WorkflowRun $run, string $message): void
    {
        $run->error_message = $message;
        $run->transitionTo(WorkflowRunStatus::Failed);

        WorkflowEvent::recordWorkflowFailed($run);
    }

    private function executeWithTimeout(callable $callback, int $timeout): mixed
    {
        // Set PHP execution timeout
        $originalTimeout = ini_get('max_execution_time');
        set_time_limit($timeout);

        try {
            return $callback();
        } finally {
            set_time_limit((int) $originalTimeout);
        }
    }
}
