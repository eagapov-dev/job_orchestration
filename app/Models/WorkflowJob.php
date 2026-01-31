<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RetryStrategy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowJob extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'workflow_id',
        'name',
        'handler',
        'config',
        'dependencies',
        'conditions',
        'priority',
        'timeout',
        'max_retries',
        'retry_strategy',
        'retry_delay',
    ];

    protected $casts = [
        'config' => 'array',
        'dependencies' => 'array',
        'conditions' => 'array',
        'priority' => 'integer',
        'timeout' => 'integer',
        'max_retries' => 'integer',
        'retry_strategy' => RetryStrategy::class,
        'retry_delay' => 'integer',
    ];

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function executions(): HasMany
    {
        return $this->hasMany(JobExecution::class);
    }

    // ─────────────────────────────────────────────────────────────
    // Methods
    // ─────────────────────────────────────────────────────────────

    /**
     * Check if this job has dependencies.
     */
    public function hasDependencies(): bool
    {
        return !empty($this->dependencies);
    }

    /**
     * Get dependency job models.
     */
    public function getDependencyJobs(): \Illuminate\Support\Collection
    {
        if (!$this->hasDependencies()) {
            return collect();
        }

        return $this->workflow->jobs->whereIn('name', $this->dependencies);
    }

    /**
     * Calculate retry delay for a specific attempt.
     */
    public function getRetryDelay(int $attempt): int
    {
        return $this->retry_strategy->calculateDelay(
            attempt: $attempt,
            baseDelay: $this->retry_delay,
            maxDelay: 3600 // Max 1 hour
        );
    }

    /**
     * Check if job can be retried based on attempt count.
     */
    public function canRetry(int $currentAttempt): bool
    {
        return $currentAttempt < $this->max_retries;
    }

    /**
     * Evaluate conditions to determine if job should run.
     *
     * @param array $context Current workflow context
     */
    public function shouldExecute(array $context): bool
    {
        if (empty($this->conditions)) {
            return true;
        }

        return $this->evaluateConditions($this->conditions, $context);
    }

    /**
     * Evaluate condition rules against context.
     */
    private function evaluateConditions(array $conditions, array $context): bool
    {
        foreach ($conditions as $condition) {
            $field = $condition['field'] ?? null;
            $operator = $condition['operator'] ?? 'equals';
            $value = $condition['value'] ?? null;

            if (!$field) {
                continue;
            }

            $contextValue = data_get($context, $field);

            $result = match ($operator) {
                'equals', '==' => $contextValue == $value,
                'not_equals', '!=' => $contextValue != $value,
                'greater_than', '>' => $contextValue > $value,
                'less_than', '<' => $contextValue < $value,
                'greater_or_equal', '>=' => $contextValue >= $value,
                'less_or_equal', '<=' => $contextValue <= $value,
                'in' => in_array($contextValue, (array) $value),
                'not_in' => !in_array($contextValue, (array) $value),
                'contains' => str_contains((string) $contextValue, (string) $value),
                'is_null' => is_null($contextValue),
                'is_not_null' => !is_null($contextValue),
                'is_true' => $contextValue === true,
                'is_false' => $contextValue === false,
                default => true,
            };

            // All conditions must pass (AND logic)
            // For OR logic, wrap in nested array
            if (!$result) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve the handler class instance.
     */
    public function resolveHandler(): object
    {
        $handlerClass = $this->handler;

        if (!class_exists($handlerClass)) {
            throw new \RuntimeException("Handler class [{$handlerClass}] does not exist.");
        }

        return app($handlerClass);
    }
}
