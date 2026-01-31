<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScheduledWorkflow;
use App\Models\Workflow;
use App\Services\Execution\WorkflowExecutor;
use Cron\CronExpression;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly WorkflowExecutor $executor
    ) {}

    /**
     * List all scheduled workflows.
     */
    public function index(Request $request): JsonResponse
    {
        $schedules = ScheduledWorkflow::query()
            ->with(['workflow:id,name,is_active'])
            ->when(
                $request->boolean('active_only', false),
                fn ($q) => $q->active()
            )
            ->when(
                $request->filled('workflow_id'),
                fn ($q) => $q->where('workflow_id', $request->input('workflow_id'))
            )
            ->orderBy('next_run_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json($schedules);
    }

    /**
     * Create a new scheduled workflow.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'workflow_id' => 'required|uuid|exists:workflows,id',
            'cron_expression' => 'required|string|max:100',
            'context' => 'nullable|array',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Validate cron expression
        if (!ScheduledWorkflow::isValidCronExpression($validated['cron_expression'])) {
            return response()->json([
                'error' => 'Invalid cron expression',
                'message' => 'The provided cron expression is not valid.',
            ], 422);
        }

        $schedule = ScheduledWorkflow::create($validated);
        $schedule->calculateNextRun();

        return response()->json([
            'data' => $schedule->load('workflow:id,name'),
            'message' => 'Schedule created successfully',
        ], 201);
    }

    /**
     * Get a specific scheduled workflow.
     */
    public function show(ScheduledWorkflow $schedule): JsonResponse
    {
        $schedule->load([
            'workflow:id,name,description,is_active',
        ]);

        // Get recent runs
        $recentRuns = $schedule->runs()
            ->latest()
            ->limit(10)
            ->get(['id', 'status', 'started_at', 'completed_at', 'created_at']);

        return response()->json([
            'data' => $schedule,
            'meta' => [
                'cron_description' => $schedule->getCronDescription(),
                'next_runs' => collect($schedule->getNextRunDates(5))
                    ->map(fn ($date) => $date->format('Y-m-d H:i:s'))
                    ->toArray(),
            ],
            'recent_runs' => $recentRuns,
        ]);
    }

    /**
     * Update a scheduled workflow.
     */
    public function update(Request $request, ScheduledWorkflow $schedule): JsonResponse
    {
        $validated = $request->validate([
            'cron_expression' => 'string|max:100',
            'context' => 'nullable|array',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Validate cron expression if provided
        if (isset($validated['cron_expression'])) {
            if (!ScheduledWorkflow::isValidCronExpression($validated['cron_expression'])) {
                return response()->json([
                    'error' => 'Invalid cron expression',
                    'message' => 'The provided cron expression is not valid.',
                ], 422);
            }
        }

        $schedule->update($validated);

        // Recalculate next run if cron changed
        if (isset($validated['cron_expression'])) {
            $schedule->calculateNextRun();
        }

        return response()->json([
            'data' => $schedule->fresh('workflow:id,name'),
            'message' => 'Schedule updated successfully',
        ]);
    }

    /**
     * Delete a scheduled workflow.
     */
    public function destroy(ScheduledWorkflow $schedule): JsonResponse
    {
        $schedule->delete();

        return response()->json([
            'message' => 'Schedule deleted successfully',
        ]);
    }

    /**
     * Toggle schedule active status.
     */
    public function toggle(ScheduledWorkflow $schedule): JsonResponse
    {
        $schedule->is_active = !$schedule->is_active;
        $schedule->save();

        if ($schedule->is_active) {
            $schedule->calculateNextRun();
        }

        return response()->json([
            'data' => $schedule,
            'message' => $schedule->is_active
                ? 'Schedule activated'
                : 'Schedule deactivated',
        ]);
    }

    /**
     * Manually trigger a scheduled workflow.
     */
    public function trigger(ScheduledWorkflow $schedule): JsonResponse
    {
        if (!$schedule->workflow) {
            return response()->json([
                'error' => 'Workflow not found',
            ], 404);
        }

        if (!$schedule->workflow->is_active) {
            return response()->json([
                'error' => 'Cannot trigger: workflow is inactive',
            ], 422);
        }

        $context = array_merge(
            $schedule->context ?? [],
            [
                '_manual_trigger' => true,
                '_schedule_id' => $schedule->id,
                '_triggered_at' => now()->toIso8601String(),
            ]
        );

        $run = $this->executor->start(
            $schedule->workflow,
            $context,
            'manual_trigger'
        );

        return response()->json([
            'data' => $run,
            'message' => 'Workflow triggered successfully',
        ]);
    }

    /**
     * Validate a cron expression.
     */
    public function validateCron(Request $request): JsonResponse
    {
        $request->validate([
            'cron_expression' => 'required|string|max:100',
        ]);

        $expression = $request->input('cron_expression');
        $isValid = ScheduledWorkflow::isValidCronExpression($expression);

        if (!$isValid) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid cron expression',
            ]);
        }

        $cron = new CronExpression($expression);
        $nextRuns = array_map(
            fn ($date) => $date->format('Y-m-d H:i:s'),
            $cron->getMultipleRunDates(5)
        );

        return response()->json([
            'valid' => true,
            'description' => (new ScheduledWorkflow(['cron_expression' => $expression]))->getCronDescription(),
            'next_runs' => $nextRuns,
        ]);
    }
}
