<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WorkflowRunStatus;
use App\Events\WorkflowRunCompleted;
use App\Events\WorkflowRunFailed;
use App\Events\WorkflowRunStarted;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class WorkflowRun extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'workflow_id',
        'status',
        'context',
        'result',
        'started_at',
        'completed_at',
        'retry_count',
        'error_message',
        'triggered_by',
    ];

    protected $casts = [
        'status' => WorkflowRunStatus::class,
        'context' => 'array',
        'result' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'retry_count' => 'integer',
    ];

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function jobExecutions(): HasMany
    {
        return $this->hasMany(JobExecution::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(WorkflowEvent::class)->orderBy('occurred_at');
    }

    // ─────────────────────────────────────────────────────────────
    // State Machine Methods
    // ─────────────────────────────────────────────────────────────

    /**
     * Transition to a new status with validation.
     */
    public function transitionTo(WorkflowRunStatus $newStatus): bool
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Cannot transition from [{$this->status->value}] to [{$newStatus->value}]"
            );
        }

        $oldStatus = $this->status;
        $this->status = $newStatus;

        // Set timestamps based on new status
        match ($newStatus) {
            WorkflowRunStatus::Running => $this->started_at ??= now(),
            WorkflowRunStatus::Completed,
            WorkflowRunStatus::Failed,
            WorkflowRunStatus::Cancelled => $this->completed_at = now(),
            default => null,
        };

        $this->save();

        // Fire events
        $this->fireStatusEvent($newStatus);

        return true;
    }

    private function fireStatusEvent(WorkflowRunStatus $status): void
    {
        match ($status) {
            WorkflowRunStatus::Running => event(new WorkflowRunStarted($this)),
            WorkflowRunStatus::Completed => event(new WorkflowRunCompleted($this)),
            WorkflowRunStatus::Failed => event(new WorkflowRunFailed($this)),
            default => null,
        };
    }

    // ─────────────────────────────────────────────────────────────
    // Context Management
    // ─────────────────────────────────────────────────────────────

    /**
     * Update context with new data (merge).
     */
    public function updateContext(array $data): self
    {
        $this->context = array_merge($this->context ?? [], $data);
        $this->save();

        return $this;
    }

    /**
     * Set a specific context key.
     */
    public function setContextValue(string $key, mixed $value): self
    {
        $context = $this->context ?? [];
        data_set($context, $key, $value);
        $this->context = $context;
        $this->save();

        return $this;
    }

    /**
     * Get a context value by key.
     */
    public function getContextValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->context, $key, $default);
    }

    // ─────────────────────────────────────────────────────────────
    // Job Execution Helpers
    // ─────────────────────────────────────────────────────────────

    /**
     * Get jobs that are ready to execute (all dependencies completed).
     */
    public function getReadyJobs(): Collection
    {
        // Reload job executions to get fresh data
        $this->load('jobExecutions.workflowJob', 'workflow.jobs');

        $completedJobNames = $this->jobExecutions
            ->where('status', \App\Enums\JobExecutionStatus::Completed)
            ->map(fn ($exec) => $exec->workflowJob->name)
            ->toArray();

        return $this->workflow->jobs->filter(function (WorkflowJob $job) use ($completedJobNames) {
            // Skip if already executed or currently executing
            $existing = $this->jobExecutions->firstWhere('workflow_job_id', $job->id);
            if ($existing && !$existing->status->canRetry()) {
                return false;
            }

            // Check if all dependencies are completed
            foreach ($job->dependencies ?? [] as $dependency) {
                if (!in_array($dependency, $completedJobNames)) {
                    return false;
                }
            }

            // Check conditions
            return $job->shouldExecute($this->context ?? []);
        });
    }

    /**
     * Check if all jobs have completed successfully.
     */
    public function isComplete(): bool
    {
        $this->load('jobExecutions.workflowJob', 'workflow.jobs');

        // Count only jobs that should execute (conditions met)
        $jobsToExecute = $this->workflow->jobs->filter(
            fn (WorkflowJob $job) => $job->shouldExecute($this->context ?? [])
        )->count();

        $completedOrSkipped = $this->jobExecutions
            ->whereIn('status', [
                \App\Enums\JobExecutionStatus::Completed,
                \App\Enums\JobExecutionStatus::Skipped,
            ])
            ->unique('workflow_job_id')
            ->count();

        return $completedOrSkipped >= $jobsToExecute;
    }

    /**
     * Check if any job has failed without remaining retries.
     */
    public function hasFatalFailure(): bool
    {
        $this->load('jobExecutions.workflowJob');

        return $this->jobExecutions
            ->where('status', \App\Enums\JobExecutionStatus::Failed)
            ->contains(function (JobExecution $execution) {
                return !$execution->workflowJob->canRetry($execution->attempt);
            });
    }

    // ─────────────────────────────────────────────────────────────
    // Statistics
    // ─────────────────────────────────────────────────────────────

    /**
     * Get execution statistics.
     */
    public function getStats(): array
    {
        $executions = $this->jobExecutions;

        return [
            'total_jobs' => $this->workflow->jobs->count(),
            'pending' => $executions->where('status', \App\Enums\JobExecutionStatus::Pending)->count(),
            'running' => $executions->where('status', \App\Enums\JobExecutionStatus::Running)->count(),
            'completed' => $executions->where('status', \App\Enums\JobExecutionStatus::Completed)->count(),
            'failed' => $executions->where('status', \App\Enums\JobExecutionStatus::Failed)->count(),
            'skipped' => $executions->where('status', \App\Enums\JobExecutionStatus::Skipped)->count(),
            'total_duration_ms' => $executions->sum('duration_ms'),
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }

    /**
     * Get duration in milliseconds.
     */
    public function getDurationMs(): ?int
    {
        if (!$this->started_at) {
            return null;
        }

        $end = $this->completed_at ?? now();
        return (int) $this->started_at->diffInMilliseconds($end);
    }

    // ─────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────

    public function scopeRunning($query)
    {
        return $query->where('status', WorkflowRunStatus::Running);
    }

    public function scopePending($query)
    {
        return $query->where('status', WorkflowRunStatus::Pending);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', WorkflowRunStatus::Completed);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', WorkflowRunStatus::Failed);
    }
}
