<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\WorkflowRunStatus;
use App\Http\Controllers\Controller;
use App\Models\WorkflowRun;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkflowRunController extends Controller
{
    public function __construct(
        private readonly WorkflowExecutor $executor
    ) {}

    /**
     * List workflow runs with filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $runs = WorkflowRun::query()
            ->with(['workflow:id,name'])
            ->when($request->filled('workflow_id'), 
                fn ($q) => $q->where('workflow_id', $request->input('workflow_id')))
            ->when($request->filled('status'), 
                fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('triggered_by'), 
                fn ($q) => $q->where('triggered_by', $request->input('triggered_by')))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json($runs);
    }

    /**
     * Get detailed run information.
     */
    public function show(WorkflowRun $run): JsonResponse
    {
        $run->load([
            'workflow:id,name,description',
            'jobExecutions' => fn ($q) => $q->orderBy('created_at'),
            'jobExecutions.workflowJob:id,name,handler',
        ]);

        return response()->json([
            'data' => $run,
            'stats' => $run->getStats(),
        ]);
    }

    /**
     * Get run execution timeline.
     */
    public function timeline(WorkflowRun $run): JsonResponse
    {
        $events = $run->events()
            ->orderBy('occurred_at')
            ->get()
            ->map(fn ($event) => [
                'id' => $event->id,
                'type' => $event->event_type,
                'occurred_at' => $event->occurred_at->toIso8601String(),
                'payload' => $event->payload,
                'job_execution_id' => $event->job_execution_id,
            ]);

        return response()->json([
            'data' => $events,
        ]);
    }

    /**
     * Get live status of all jobs in a run.
     */
    public function status(WorkflowRun $run): JsonResponse
    {
        $run->load([
            'workflow.jobs',
            'jobExecutions' => fn ($q) => $q->latestAttempt(),
        ]);

        $jobStatuses = $run->workflow->jobs->map(function ($job) use ($run) {
            $execution = $run->jobExecutions
                ->where('workflow_job_id', $job->id)
                ->sortByDesc('attempt')
                ->first();

            return [
                'job_id' => $job->id,
                'name' => $job->name,
                'status' => $execution?->status->value ?? 'waiting',
                'attempt' => $execution?->attempt ?? 0,
                'started_at' => $execution?->started_at?->toIso8601String(),
                'completed_at' => $execution?->completed_at?->toIso8601String(),
                'duration_ms' => $execution?->duration_ms,
                'error' => $execution?->error_message,
                'dependencies' => $job->dependencies ?? [],
            ];
        });

        return response()->json([
            'run_status' => $run->status->value,
            'jobs' => $jobStatuses,
            'progress' => [
                'completed' => $jobStatuses->whereIn('status', ['completed', 'skipped'])->count(),
                'total' => $jobStatuses->count(),
            ],
        ]);
    }

    /**
     * Cancel a running workflow.
     */
    public function cancel(Request $request, WorkflowRun $run): JsonResponse
    {
        if ($run->status->isTerminal()) {
            return response()->json([
                'error' => 'Cannot cancel a workflow that has already finished',
            ], 422);
        }

        $this->executor->cancel(
            $run,
            $request->input('reason', 'Cancelled via API')
        );

        return response()->json([
            'data' => $run->fresh(),
            'message' => 'Workflow cancelled successfully',
        ]);
    }

    /**
     * Retry a failed workflow.
     */
    public function retry(WorkflowRun $run): JsonResponse
    {
        if ($run->status !== WorkflowRunStatus::Failed) {
            return response()->json([
                'error' => 'Can only retry failed workflows',
            ], 422);
        }

        $this->executor->retry($run);

        return response()->json([
            'data' => $run->fresh(),
            'message' => 'Workflow retry initiated',
        ]);
    }

    /**
     * Get workflow run logs.
     */
    public function logs(Request $request, WorkflowRun $run): JsonResponse
    {
        $events = $run->events()
            ->when($request->filled('job_name'), function ($q) use ($request, $run) {
                $job = $run->workflow->jobs->firstWhere('name', $request->input('job_name'));
                if ($job) {
                    $q->whereHas('jobExecution', fn ($q2) => $q2->where('workflow_job_id', $job->id));
                }
            })
            ->when($request->filled('event_type'), 
                fn ($q) => $q->where('event_type', $request->input('event_type')))
            ->orderBy('occurred_at', $request->input('order', 'asc'))
            ->limit($request->integer('limit', 100))
            ->get();

        return response()->json([
            'data' => $events,
        ]);
    }
}
