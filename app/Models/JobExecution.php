<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JobExecutionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobExecution extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'workflow_run_id',
        'workflow_job_id',
        'status',
        'attempt',
        'input',
        'output',
        'queued_at',
        'started_at',
        'completed_at',
        'duration_ms',
        'error_message',
        'error_trace',
        'worker_id',
    ];

    protected $casts = [
        'status' => JobExecutionStatus::class,
        'attempt' => 'integer',
        'input' => 'array',
        'output' => 'array',
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'duration_ms' => 'integer',
        'error_trace' => 'array',
    ];

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    public function workflowRun(): BelongsTo
    {
        return $this->belongsTo(WorkflowRun::class);
    }

    public function workflowJob(): BelongsTo
    {
        return $this->belongsTo(WorkflowJob::class);
    }

    // ─────────────────────────────────────────────────────────────
    // Status Transitions
    // ─────────────────────────────────────────────────────────────

    public function markAsQueued(): self
    {
        $this->update([
            'status' => JobExecutionStatus::Queued,
            'queued_at' => now(),
        ]);

        return $this;
    }

    public function markAsRunning(?string $workerId = null): self
    {
        $this->update([
            'status' => JobExecutionStatus::Running,
            'started_at' => now(),
            'worker_id' => $workerId ?? gethostname(),
        ]);

        return $this;
    }

    public function markAsCompleted(array $output = []): self
    {
        $this->update([
            'status' => JobExecutionStatus::Completed,
            'output' => $output,
            'completed_at' => now(),
            'duration_ms' => $this->calculateDuration(),
        ]);

        return $this;
    }

    public function markAsFailed(string $message, ?array $trace = null): self
    {
        $this->update([
            'status' => JobExecutionStatus::Failed,
            'error_message' => $message,
            'error_trace' => $trace,
            'completed_at' => now(),
            'duration_ms' => $this->calculateDuration(),
        ]);

        return $this;
    }

    public function markAsSkipped(string $reason = 'Conditions not met'): self
    {
        $this->update([
            'status' => JobExecutionStatus::Skipped,
            'error_message' => $reason,
            'completed_at' => now(),
        ]);

        return $this;
    }

    public function markAsCancelled(): self
    {
        $this->update([
            'status' => JobExecutionStatus::Cancelled,
            'completed_at' => now(),
            'duration_ms' => $this->calculateDuration(),
        ]);

        return $this;
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────

    private function calculateDuration(): ?int
    {
        if (!$this->started_at) {
            return null;
        }

        return (int) $this->started_at->diffInMilliseconds(now());
    }

    /**
     * Check if this execution can be retried.
     */
    public function canRetry(): bool
    {
        return $this->status->canRetry() 
            && $this->workflowJob->canRetry($this->attempt);
    }

    /**
     * Get delay before next retry attempt.
     */
    public function getRetryDelay(): int
    {
        return $this->workflowJob->getRetryDelay($this->attempt + 1);
    }

    /**
     * Create a retry execution.
     */
    public function createRetry(): self
    {
        return self::create([
            'workflow_run_id' => $this->workflow_run_id,
            'workflow_job_id' => $this->workflow_job_id,
            'status' => JobExecutionStatus::Pending,
            'attempt' => $this->attempt + 1,
            'input' => $this->input,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────

    public function scopeLatestAttempt($query)
    {
        return $query->orderBy('attempt', 'desc');
    }

    public function scopeForJob($query, string $jobId)
    {
        return $query->where('workflow_job_id', $jobId);
    }
}
