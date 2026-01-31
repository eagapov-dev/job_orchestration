<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\RetryStrategy;
use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkflowController extends Controller
{
    public function __construct(
        private readonly WorkflowExecutor $executor
    ) {}

    /**
     * List all workflows.
     */
    public function index(Request $request): JsonResponse
    {
        $workflows = Workflow::query()
            ->when($request->boolean('active_only', true), fn ($q) => $q->active())
            ->withCount(['jobs', 'runs'])
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return response()->json($workflows);
    }

    /**
     * Create a new workflow.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateWorkflowRequest($request);

        // Validate handlers exist
        foreach ($validated['jobs'] as $job) {
            if (!class_exists($job['handler'])) {
                return response()->json([
                    'error' => "Handler class not found: {$job['handler']}",
                ], 422);
            }
        }

        // Validate dependencies
        $jobNames = collect($validated['jobs'])->pluck('name')->toArray();
        foreach ($validated['jobs'] as $job) {
            foreach ($job['dependencies'] ?? [] as $dep) {
                if (!in_array($dep, $jobNames)) {
                    return response()->json([
                        'error' => "Job '{$job['name']}' has unknown dependency: {$dep}",
                    ], 422);
                }
            }
        }

        $workflow = DB::transaction(function () use ($validated) {
            // Create workflow
            $workflow = Workflow::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'default_context' => $validated['default_context'] ?? [],
                'is_active' => true,
                'version' => 1,
                'definition' => $this->buildDefinition($validated['jobs']),
            ]);

            // Create jobs
            foreach ($validated['jobs'] as $jobData) {
                WorkflowJob::create([
                    'workflow_id' => $workflow->id,
                    'name' => $jobData['name'],
                    'handler' => $jobData['handler'],
                    'dependencies' => $jobData['dependencies'] ?? [],
                    'conditions' => $jobData['conditions'] ?? [],
                    'config' => $jobData['config'] ?? [],
                    'priority' => $jobData['priority'] ?? 0,
                    'timeout' => $jobData['timeout'] ?? 300,
                    'max_retries' => $jobData['max_retries'] ?? 3,
                    'retry_strategy' => RetryStrategy::from($jobData['retry_strategy'] ?? 'exponential'),
                    'retry_delay' => $jobData['retry_delay'] ?? 60,
                ]);
            }

            return $workflow;
        });

        $workflow->load('jobs');

        return response()->json([
            'data' => $workflow,
            'message' => 'Workflow created successfully',
        ], 201);
    }

    /**
     * Update an existing workflow.
     */
    public function update(Request $request, Workflow $workflow): JsonResponse
    {
        // Check for running workflows
        $runningCount = $workflow->runs()->running()->count();

        if ($runningCount > 0) {
            return response()->json([
                'error' => "Cannot update workflow with {$runningCount} running instances",
            ], 422);
        }

        $validated = $this->validateWorkflowRequest($request, $workflow);

        // Validate handlers exist
        foreach ($validated['jobs'] as $job) {
            if (!class_exists($job['handler'])) {
                return response()->json([
                    'error' => "Handler class not found: {$job['handler']}",
                ], 422);
            }
        }

        // Validate dependencies
        $jobNames = collect($validated['jobs'])->pluck('name')->toArray();
        foreach ($validated['jobs'] as $job) {
            foreach ($job['dependencies'] ?? [] as $dep) {
                if (!in_array($dep, $jobNames)) {
                    return response()->json([
                        'error' => "Job '{$job['name']}' has unknown dependency: {$dep}",
                    ], 422);
                }
            }
        }

        DB::transaction(function () use ($workflow, $validated) {
            // Update workflow
            $workflow->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'default_context' => $validated['default_context'] ?? [],
                'definition' => $this->buildDefinition($validated['jobs']),
                'version' => $workflow->version + 1,
            ]);

            // Delete old jobs and create new ones
            $workflow->jobs()->delete();

            foreach ($validated['jobs'] as $jobData) {
                WorkflowJob::create([
                    'workflow_id' => $workflow->id,
                    'name' => $jobData['name'],
                    'handler' => $jobData['handler'],
                    'dependencies' => $jobData['dependencies'] ?? [],
                    'conditions' => $jobData['conditions'] ?? [],
                    'config' => $jobData['config'] ?? [],
                    'priority' => $jobData['priority'] ?? 0,
                    'timeout' => $jobData['timeout'] ?? 300,
                    'max_retries' => $jobData['max_retries'] ?? 3,
                    'retry_strategy' => RetryStrategy::from($jobData['retry_strategy'] ?? 'exponential'),
                    'retry_delay' => $jobData['retry_delay'] ?? 60,
                ]);
            }
        });

        $workflow->refresh();
        $workflow->load('jobs');

        return response()->json([
            'data' => $workflow,
            'message' => 'Workflow updated successfully',
        ]);
    }

    /**
     * Validate workflow request data.
     */
    private function validateWorkflowRequest(Request $request, ?Workflow $workflow = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('workflows', 'name')->ignore($workflow?->id),
            ],
            'description' => 'nullable|string|max:1000',
            'default_context' => 'array',
            'jobs' => 'required|array|min:1',
            'jobs.*.name' => 'required|string|max:100',
            'jobs.*.handler' => 'required|string',
            'jobs.*.dependencies' => 'array',
            'jobs.*.dependencies.*' => 'string',
            'jobs.*.conditions' => 'array',
            'jobs.*.conditions.*.field' => 'required_with:jobs.*.conditions|string',
            'jobs.*.conditions.*.operator' => 'required_with:jobs.*.conditions|string',
            'jobs.*.conditions.*.value' => 'present',
            'jobs.*.config' => 'array',
            'jobs.*.priority' => 'integer|min:0|max:100',
            'jobs.*.timeout' => 'integer|min:1|max:86400',
            'jobs.*.max_retries' => 'integer|min:0|max:10',
            'jobs.*.retry_strategy' => 'string|in:fixed,linear,exponential',
            'jobs.*.retry_delay' => 'integer|min:0|max:3600',
        ]);
    }

    /**
     * Build workflow definition from jobs data.
     */
    private function buildDefinition(array $jobs): array
    {
        $definition = [
            'jobs' => [],
            'edges' => [],
        ];

        foreach ($jobs as $job) {
            $definition['jobs'][] = $job['name'];

            foreach ($job['dependencies'] ?? [] as $dep) {
                $definition['edges'][] = [
                    'from' => $dep,
                    'to' => $job['name'],
                ];
            }
        }

        return $definition;
    }

    /**
     * Get a single workflow with its jobs.
     */
    public function show(Workflow $workflow): JsonResponse
    {
        $workflow->load(['jobs' => fn ($q) => $q->orderBy('priority', 'desc')]);
        
        return response()->json([
            'data' => $workflow,
            'meta' => [
                'entry_jobs' => $workflow->getEntryJobs()->pluck('name'),
                'total_jobs' => $workflow->jobs->count(),
                'is_valid_dag' => $workflow->validateDag(),
            ],
        ]);
    }

    /**
     * Start a workflow run.
     */
    public function start(Request $request, Workflow $workflow): JsonResponse
    {
        $validated = $request->validate([
            'context' => 'array',
            'triggered_by' => 'string|max:50',
        ]);

        if (!$workflow->is_active) {
            return response()->json([
                'error' => 'Workflow is not active',
            ], 422);
        }

        $run = $this->executor->start(
            $workflow,
            $validated['context'] ?? [],
            $validated['triggered_by'] ?? 'api'
        );

        return response()->json([
            'data' => $run,
            'message' => 'Workflow started successfully',
        ], 201);
    }

    /**
     * Get workflow DAG for visualization.
     */
    public function dag(Workflow $workflow): JsonResponse
    {
        $workflow->load('jobs');

        $nodes = $workflow->jobs->map(fn ($job) => [
            'id' => $job->id,
            'name' => $job->name,
            'handler' => class_basename($job->handler),
            'priority' => $job->priority,
            'has_conditions' => !empty($job->conditions),
            'timeout' => $job->timeout,
            'max_retries' => $job->max_retries,
        ]);

        $edges = [];
        foreach ($workflow->jobs as $job) {
            foreach ($job->dependencies ?? [] as $dependency) {
                $depJob = $workflow->jobs->firstWhere('name', $dependency);
                if ($depJob) {
                    $edges[] = [
                        'from' => $depJob->id,
                        'to' => $job->id,
                    ];
                }
            }
        }

        return response()->json([
            'nodes' => $nodes,
            'edges' => $edges,
        ]);
    }

    /**
     * Delete a workflow (soft delete).
     */
    public function destroy(Workflow $workflow): JsonResponse
    {
        // Check for running workflows
        $runningCount = $workflow->runs()->running()->count();
        
        if ($runningCount > 0) {
            return response()->json([
                'error' => "Cannot delete workflow with {$runningCount} running instances",
            ], 422);
        }

        $workflow->delete();

        return response()->json([
            'message' => 'Workflow deleted successfully',
        ]);
    }

    /**
     * Toggle workflow active status.
     */
    public function toggle(Workflow $workflow): JsonResponse
    {
        $workflow->is_active = !$workflow->is_active;
        $workflow->save();

        return response()->json([
            'data' => $workflow,
            'message' => $workflow->is_active ? 'Workflow activated' : 'Workflow deactivated',
        ]);
    }
}
