<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Workflow extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'definition',
        'default_context',
        'is_active',
        'version',
    ];

    protected $casts = [
        'definition' => 'array',
        'default_context' => 'array',
        'is_active' => 'boolean',
        'version' => 'integer',
    ];

    // ─────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────

    public function jobs(): HasMany
    {
        return $this->hasMany(WorkflowJob::class)->orderBy('priority', 'desc');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(WorkflowRun::class);
    }

    // ─────────────────────────────────────────────────────────────
    // Accessors & Methods
    // ─────────────────────────────────────────────────────────────

    /**
     * Get jobs that have no dependencies (entry points).
     */
    public function getEntryJobs(): Collection
    {
        return $this->jobs->filter(fn (WorkflowJob $job) => empty($job->dependencies));
    }

    /**
     * Get jobs that depend on a specific job.
     */
    public function getDependentJobs(string $jobName): Collection
    {
        return $this->jobs->filter(
            fn (WorkflowJob $job) => in_array($jobName, $job->dependencies ?? [])
        );
    }

    /**
     * Validate the workflow DAG for cycles.
     */
    public function validateDag(): bool
    {
        $visited = [];
        $recursionStack = [];

        foreach ($this->jobs as $job) {
            if ($this->hasCycle($job->name, $visited, $recursionStack)) {
                return false;
            }
        }

        return true;
    }

    private function hasCycle(string $jobName, array &$visited, array &$recursionStack): bool
    {
        $visited[$jobName] = true;
        $recursionStack[$jobName] = true;

        $job = $this->jobs->firstWhere('name', $jobName);
        
        foreach ($job->dependencies ?? [] as $dependency) {
            if (!isset($visited[$dependency])) {
                if ($this->hasCycle($dependency, $visited, $recursionStack)) {
                    return true;
                }
            } elseif ($recursionStack[$dependency] ?? false) {
                return true;
            }
        }

        $recursionStack[$jobName] = false;
        return false;
    }

    /**
     * Create a new version of this workflow.
     */
    public function createNewVersion(): self
    {
        $newWorkflow = $this->replicate();
        $newWorkflow->version = $this->version + 1;
        $newWorkflow->save();

        foreach ($this->jobs as $job) {
            $newJob = $job->replicate();
            $newJob->workflow_id = $newWorkflow->id;
            $newJob->save();
        }

        return $newWorkflow;
    }

    // ─────────────────────────────────────────────────────────────
    // Scopes
    // ─────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLatestVersion($query)
    {
        return $query->orderBy('version', 'desc');
    }
}
