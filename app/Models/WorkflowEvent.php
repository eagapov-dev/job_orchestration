<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowEvent extends Model
{
    use HasUuids;

    protected $fillable = [
        'workflow_run_id',
        'job_execution_id',
        'event_type',
        'payload',
        'metadata',
        'occurred_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];

    // ─────────────────────────────────────────────────────────────
    // Event Types
    // ─────────────────────────────────────────────────────────────

    public const TYPE_WORKFLOW_STARTED = 'workflow.started';
    public const TYPE_WORKFLOW_COMPLETED = 'workflow.completed';
    public const TYPE_WORKFLOW_FAILED = 'workflow.failed';
    public const TYPE_WORKFLOW_CANCELLED = 'workflow.cancelled';
    
    public const TYPE_JOB_QUEUED = 'job.queued';
    public const TYPE_JOB_STARTED = 'job.started';
    public const TYPE_JOB_COMPLETED = 'job.completed';
    public const TYPE_JOB_FAILED = 'job.failed';
    public const TYPE_JOB_RETRYING = 'job.retrying';
    public const TYPE_JOB_SKIPPED = 'job.skipped';

    public const TYPE_CONTEXT_UPDATED = 'context.updated';

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    public function workflowRun(): BelongsTo
    {
        return $this->belongsTo(WorkflowRun::class);
    }

    public function jobExecution(): BelongsTo
    {
        return $this->belongsTo(JobExecution::class);
    }

    // ─────────────────────────────────────────────────────────────
    // Factory Methods
    // ─────────────────────────────────────────────────────────────

    public static function record(
        WorkflowRun $run,
        string $eventType,
        array $payload = [],
        ?JobExecution $execution = null,
        ?array $metadata = null
    ): self {
        return self::create([
            'workflow_run_id' => $run->id,
            'job_execution_id' => $execution?->id,
            'event_type' => $eventType,
            'payload' => $payload,
            'metadata' => $metadata ?? [
                'hostname' => gethostname(),
                'php_version' => PHP_VERSION,
            ],
            'occurred_at' => now(),
        ]);
    }

    public static function recordWorkflowStarted(WorkflowRun $run): self
    {
        return self::record($run, self::TYPE_WORKFLOW_STARTED, [
            'workflow_id' => $run->workflow_id,
            'workflow_name' => $run->workflow->name,
            'triggered_by' => $run->triggered_by,
            'initial_context' => $run->context,
        ]);
    }

    public static function recordWorkflowCompleted(WorkflowRun $run): self
    {
        return self::record($run, self::TYPE_WORKFLOW_COMPLETED, [
            'duration_ms' => $run->getDurationMs(),
            'result' => $run->result,
            'stats' => $run->getStats(),
        ]);
    }

    public static function recordWorkflowFailed(WorkflowRun $run): self
    {
        return self::record($run, self::TYPE_WORKFLOW_FAILED, [
            'error_message' => $run->error_message,
            'duration_ms' => $run->getDurationMs(),
        ]);
    }

    public static function recordJobStarted(JobExecution $execution): self
    {
        return self::record(
            $execution->workflowRun,
            self::TYPE_JOB_STARTED,
            [
                'job_name' => $execution->workflowJob->name,
                'handler' => $execution->workflowJob->handler,
                'attempt' => $execution->attempt,
                'input' => $execution->input,
            ],
            $execution
        );
    }

    public static function recordJobCompleted(JobExecution $execution): self
    {
        return self::record(
            $execution->workflowRun,
            self::TYPE_JOB_COMPLETED,
            [
                'job_name' => $execution->workflowJob->name,
                'duration_ms' => $execution->duration_ms,
                'output' => $execution->output,
            ],
            $execution
        );
    }

    public static function recordJobFailed(JobExecution $execution): self
    {
        return self::record(
            $execution->workflowRun,
            self::TYPE_JOB_FAILED,
            [
                'job_name' => $execution->workflowJob->name,
                'error_message' => $execution->error_message,
                'error_trace' => $execution->error_trace,
                'attempt' => $execution->attempt,
                'can_retry' => $execution->canRetry(),
            ],
            $execution
        );
    }

    // ─────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────

    public function scopeOfType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeRecent($query, int $minutes = 60)
    {
        return $query->where('occurred_at', '>=', now()->subMinutes($minutes));
    }
}
