<?php

declare(strict_types=1);

namespace App\Models;

use Cron\CronExpression;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduledWorkflow extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'workflow_id',
        'cron_expression',
        'context',
        'description',
        'is_active',
        'last_run_at',
        'next_run_at',
        'run_count',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'context' => 'array',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
        'next_run_at' => 'datetime',
        'run_count' => 'integer',
    ];

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    /**
     * Get the workflow this schedule belongs to.
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * Get runs triggered by this schedule.
     */
    public function runs(): HasMany
    {
        return $this->hasMany(WorkflowRun::class, 'workflow_id', 'workflow_id')
            ->where('triggered_by', 'scheduler');
    }

    // ─────────────────────────────────────────────────────────────
    // Methods
    // ─────────────────────────────────────────────────────────────

    /**
     * Check if the schedule is due to run.
     */
    public function isDue(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $cron = new CronExpression($this->cron_expression);
        return $cron->isDue();
    }

    /**
     * Calculate and update the next run time.
     */
    public function calculateNextRun(): void
    {
        $cron = new CronExpression($this->cron_expression);
        $this->next_run_at = $cron->getNextRunDate();
        $this->save();
    }

    /**
     * Mark as run and update stats.
     */
    public function markAsRun(): void
    {
        $this->last_run_at = now();
        $this->run_count++;
        $this->calculateNextRun();
    }

    /**
     * Get human-readable cron description.
     */
    public function getCronDescription(): string
    {
        return match ($this->cron_expression) {
            '* * * * *' => 'Every minute',
            '*/5 * * * *' => 'Every 5 minutes',
            '*/10 * * * *' => 'Every 10 minutes',
            '*/15 * * * *' => 'Every 15 minutes',
            '*/30 * * * *' => 'Every 30 minutes',
            '0 * * * *' => 'Every hour',
            '0 */2 * * *' => 'Every 2 hours',
            '0 */4 * * *' => 'Every 4 hours',
            '0 */6 * * *' => 'Every 6 hours',
            '0 */12 * * *' => 'Every 12 hours',
            '0 0 * * *' => 'Daily at midnight',
            '0 6 * * *' => 'Daily at 6:00 AM',
            '0 12 * * *' => 'Daily at noon',
            '0 18 * * *' => 'Daily at 6:00 PM',
            '0 0 * * 0' => 'Weekly on Sunday at midnight',
            '0 0 * * 1' => 'Weekly on Monday at midnight',
            '0 0 1 * *' => 'Monthly on the 1st at midnight',
            '0 0 15 * *' => 'Monthly on the 15th at midnight',
            default => $this->cron_expression,
        };
    }

    /**
     * Get the previous run date.
     */
    public function getPreviousRunDate(): ?\DateTimeInterface
    {
        $cron = new CronExpression($this->cron_expression);
        return $cron->getPreviousRunDate();
    }

    /**
     * Get the next N run dates.
     *
     * @param int $count Number of dates to return
     * @return array<\DateTimeInterface>
     */
    public function getNextRunDates(int $count = 5): array
    {
        $cron = new CronExpression($this->cron_expression);
        return $cron->getMultipleRunDates($count);
    }

    /**
     * Validate a cron expression.
     */
    public static function isValidCronExpression(string $expression): bool
    {
        try {
            new CronExpression($expression);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────

    /**
     * Scope to active schedules only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to inactive schedules only.
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope to schedules that are due.
     */
    public function scopeDue($query)
    {
        return $query->active()
            ->where(function ($q) {
                $q->whereNull('next_run_at')
                    ->orWhere('next_run_at', '<=', now());
            });
    }

    /**
     * Scope to schedules for a specific workflow.
     */
    public function scopeForWorkflow($query, string $workflowId)
    {
        return $query->where('workflow_id', $workflowId);
    }
}
