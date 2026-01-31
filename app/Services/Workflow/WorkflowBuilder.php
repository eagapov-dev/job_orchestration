<?php

declare(strict_types=1);

namespace App\Services\Workflow;

use App\Enums\RetryStrategy;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use Illuminate\Support\Str;

class WorkflowBuilder
{
    private string $name;
    private ?string $description = null;
    private array $defaultContext = [];
    private array $jobs = [];
    private ?string $currentJob = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * Start building a new workflow.
     */
    public static function create(string $name): self
    {
        return new self($name);
    }

    /**
     * Set workflow description.
     */
    public function description(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    /**
     * Set default context data.
     */
    public function withContext(array $context): self
    {
        $this->defaultContext = array_merge($this->defaultContext, $context);
        return $this;
    }

    // ─────────────────────────────────────────────────────────────
    // Job Definition
    // ─────────────────────────────────────────────────────────────

    /**
     * Add a job to the workflow.
     *
     * @param string $handler Fully qualified class name of the handler
     * @param string|null $name Optional custom name (defaults to class basename)
     */
    public function addJob(string $handler, ?string $name = null): self
    {
        $name = $name ?? class_basename($handler);
        
        $this->jobs[$name] = [
            'name' => $name,
            'handler' => $handler,
            'config' => [],
            'dependencies' => [],
            'conditions' => [],
            'priority' => 0,
            'timeout' => 300,
            'max_retries' => 3,
            'retry_strategy' => RetryStrategy::Exponential->value,
            'retry_delay' => 60,
        ];

        $this->currentJob = $name;

        return $this;
    }

    /**
     * Set dependencies for the current job.
     *
     * @param string|array $dependencies Job name(s) this job depends on
     */
    public function dependsOn(string|array $dependencies): self
    {
        $this->ensureCurrentJob();
        
        $dependencies = is_array($dependencies) ? $dependencies : [$dependencies];
        
        // Resolve handler class names to job names
        $resolvedDeps = array_map(function ($dep) {
            // If it's a class name, convert to job name
            if (class_exists($dep)) {
                return class_basename($dep);
            }
            return $dep;
        }, $dependencies);

        $this->jobs[$this->currentJob]['dependencies'] = array_unique(
            array_merge(
                $this->jobs[$this->currentJob]['dependencies'],
                $resolvedDeps
            )
        );

        return $this;
    }

    /**
     * Add a conditional execution rule.
     *
     * @param string $field Context field path (dot notation)
     * @param string $operator Comparison operator
     * @param mixed $value Value to compare against
     */
    public function when(string $field, string $operator, mixed $value): self
    {
        $this->ensureCurrentJob();

        $this->jobs[$this->currentJob]['conditions'][] = [
            'field' => $field,
            'operator' => $operator,
            'value' => $value,
        ];

        return $this;
    }

    /**
     * Shorthand for when($field, 'equals', $value).
     */
    public function whenEquals(string $field, mixed $value): self
    {
        return $this->when($field, 'equals', $value);
    }

    /**
     * Shorthand for when($field, 'is_true', true).
     */
    public function whenTrue(string $field): self
    {
        return $this->when($field, 'is_true', true);
    }

    /**
     * Shorthand for when($field, 'is_false', false).
     */
    public function whenFalse(string $field): self
    {
        return $this->when($field, 'is_false', false);
    }

    /**
     * Set job configuration.
     */
    public function withConfig(array $config): self
    {
        $this->ensureCurrentJob();

        $this->jobs[$this->currentJob]['config'] = array_merge(
            $this->jobs[$this->currentJob]['config'],
            $config
        );

        return $this;
    }

    /**
     * Set job priority (higher = runs first among ready jobs).
     */
    public function priority(int $priority): self
    {
        $this->ensureCurrentJob();
        $this->jobs[$this->currentJob]['priority'] = $priority;
        return $this;
    }

    /**
     * Set job timeout in seconds.
     */
    public function timeout(int $seconds): self
    {
        $this->ensureCurrentJob();
        $this->jobs[$this->currentJob]['timeout'] = $seconds;
        return $this;
    }

    /**
     * Configure retry behavior.
     */
    public function retries(
        int $maxRetries,
        RetryStrategy $strategy = RetryStrategy::Exponential,
        int $delaySeconds = 60
    ): self {
        $this->ensureCurrentJob();

        $this->jobs[$this->currentJob]['max_retries'] = $maxRetries;
        $this->jobs[$this->currentJob]['retry_strategy'] = $strategy->value;
        $this->jobs[$this->currentJob]['retry_delay'] = $delaySeconds;

        return $this;
    }

    /**
     * Disable retries for current job.
     */
    public function noRetries(): self
    {
        return $this->retries(0);
    }

    // ─────────────────────────────────────────────────────────────
    // Parallel Jobs
    // ─────────────────────────────────────────────────────────────

    /**
     * Add multiple jobs that run in parallel.
     *
     * @param array $handlers Array of handler class names
     * @param string|array|null $dependsOn Common dependencies for all jobs
     */
    public function parallel(array $handlers, string|array|null $dependsOn = null): self
    {
        foreach ($handlers as $handler) {
            $this->addJob($handler);
            
            if ($dependsOn !== null) {
                $this->dependsOn($dependsOn);
            }
        }

        return $this;
    }

    // ─────────────────────────────────────────────────────────────
    // Build
    // ─────────────────────────────────────────────────────────────

    /**
     * Validate the workflow configuration.
     *
     * @throws \InvalidArgumentException
     */
    public function validate(): self
    {
        if (empty($this->jobs)) {
            throw new \InvalidArgumentException('Workflow must have at least one job.');
        }

        // Check for circular dependencies
        foreach ($this->jobs as $jobName => $job) {
            $this->checkCircularDependency($jobName, []);
        }

        // Check for missing dependencies
        foreach ($this->jobs as $jobName => $job) {
            foreach ($job['dependencies'] as $dependency) {
                if (!isset($this->jobs[$dependency])) {
                    throw new \InvalidArgumentException(
                        "Job [{$jobName}] depends on undefined job [{$dependency}]."
                    );
                }
            }
        }

        // Check for valid handler classes
        foreach ($this->jobs as $jobName => $job) {
            if (!class_exists($job['handler'])) {
                throw new \InvalidArgumentException(
                    "Handler class [{$job['handler']}] for job [{$jobName}] does not exist."
                );
            }
        }

        return $this;
    }

    private function checkCircularDependency(string $jobName, array $path): void
    {
        if (in_array($jobName, $path)) {
            $path[] = $jobName;
            throw new \InvalidArgumentException(
                'Circular dependency detected: ' . implode(' -> ', $path)
            );
        }

        $path[] = $jobName;

        foreach ($this->jobs[$jobName]['dependencies'] as $dependency) {
            $this->checkCircularDependency($dependency, $path);
        }
    }

    /**
     * Build and save the workflow to database.
     */
    public function save(): Workflow
    {
        $this->validate();

        // Generate DAG definition
        $definition = [
            'jobs' => array_keys($this->jobs),
            'edges' => $this->buildEdges(),
        ];

        // Create workflow
        $workflow = Workflow::create([
            'name' => $this->name,
            'description' => $this->description,
            'definition' => $definition,
            'default_context' => $this->defaultContext,
            'is_active' => true,
            'version' => 1,
        ]);

        // Create jobs
        foreach ($this->jobs as $jobConfig) {
            WorkflowJob::create([
                'workflow_id' => $workflow->id,
                'name' => $jobConfig['name'],
                'handler' => $jobConfig['handler'],
                'config' => $jobConfig['config'],
                'dependencies' => $jobConfig['dependencies'],
                'conditions' => $jobConfig['conditions'],
                'priority' => $jobConfig['priority'],
                'timeout' => $jobConfig['timeout'],
                'max_retries' => $jobConfig['max_retries'],
                'retry_strategy' => $jobConfig['retry_strategy'],
                'retry_delay' => $jobConfig['retry_delay'],
            ]);
        }

        return $workflow->fresh(['jobs']);
    }

    /**
     * Build edge list for DAG visualization.
     */
    private function buildEdges(): array
    {
        $edges = [];

        foreach ($this->jobs as $jobName => $job) {
            foreach ($job['dependencies'] as $dependency) {
                $edges[] = [
                    'from' => $dependency,
                    'to' => $jobName,
                ];
            }
        }

        return $edges;
    }

    private function ensureCurrentJob(): void
    {
        if ($this->currentJob === null) {
            throw new \LogicException('No job selected. Call addJob() first.');
        }
    }

    /**
     * Get the current workflow configuration (for preview).
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'default_context' => $this->defaultContext,
            'jobs' => $this->jobs,
        ];
    }
}
