<?php

namespace Tests\Feature\Api;

use App\Enums\JobExecutionStatus;
use App\Enums\WorkflowRunStatus;
use App\Models\JobExecution;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use App\Models\WorkflowRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WorkflowRunControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_runs(): void
    {
        $workflow = Workflow::factory()->create();
        WorkflowRun::factory()->count(5)->create(['workflow_id' => $workflow->id]);

        $response = $this->getJson('/api/v1/runs');

        $response->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_can_filter_runs_by_workflow(): void
    {
        $workflow1 = Workflow::factory()->create();
        $workflow2 = Workflow::factory()->create();

        WorkflowRun::factory()->count(3)->create(['workflow_id' => $workflow1->id]);
        WorkflowRun::factory()->count(2)->create(['workflow_id' => $workflow2->id]);

        $response = $this->getJson("/api/v1/runs?workflow_id={$workflow1->id}");

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_can_filter_runs_by_status(): void
    {
        $workflow = Workflow::factory()->create();

        WorkflowRun::factory()->count(2)->completed()->create(['workflow_id' => $workflow->id]);
        WorkflowRun::factory()->count(3)->failed()->create(['workflow_id' => $workflow->id]);

        $response = $this->getJson('/api/v1/runs?status=completed');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_can_get_run_details(): void
    {
        $workflow = Workflow::factory()->create();
        $run = WorkflowRun::factory()->create(['workflow_id' => $workflow->id]);

        $response = $this->getJson("/api/v1/runs/{$run->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $run->id)
            ->assertJsonPath('data.workflow.id', $workflow->id);
    }

    public function test_can_get_run_status(): void
    {
        $workflow = Workflow::factory()->create();
        $job1 = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Job1',
            'dependencies' => [],
        ]);
        $job2 = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Job2',
            'dependencies' => ['Job1'],
        ]);

        $run = WorkflowRun::factory()->running()->create(['workflow_id' => $workflow->id]);

        JobExecution::factory()->completed()->create([
            'workflow_run_id' => $run->id,
            'workflow_job_id' => $job1->id,
        ]);
        JobExecution::factory()->running()->create([
            'workflow_run_id' => $run->id,
            'workflow_job_id' => $job2->id,
        ]);

        $response = $this->getJson("/api/v1/runs/{$run->id}/status");

        $response->assertOk()
            ->assertJsonPath('run_status', 'running')
            ->assertJsonCount(2, 'jobs')
            ->assertJsonPath('progress.completed', 1)
            ->assertJsonPath('progress.total', 2);
    }

    public function test_can_get_run_timeline(): void
    {
        $run = WorkflowRun::factory()->create();

        // Create some events
        \App\Models\WorkflowEvent::create([
            'workflow_run_id' => $run->id,
            'event_type' => 'workflow.started',
            'payload' => [],
            'occurred_at' => now()->subMinutes(5),
        ]);
        \App\Models\WorkflowEvent::create([
            'workflow_run_id' => $run->id,
            'event_type' => 'job.completed',
            'payload' => ['job_name' => 'TestJob'],
            'occurred_at' => now(),
        ]);

        $response = $this->getJson("/api/v1/runs/{$run->id}/timeline");

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_can_cancel_running_workflow(): void
    {
        Queue::fake();

        $run = WorkflowRun::factory()->running()->create();

        $response = $this->postJson("/api/v1/runs/{$run->id}/cancel", [
            'reason' => 'Test cancellation',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Workflow cancelled successfully');

        $this->assertEquals(WorkflowRunStatus::Cancelled, $run->fresh()->status);
    }

    public function test_cannot_cancel_completed_workflow(): void
    {
        $run = WorkflowRun::factory()->completed()->create();

        $response = $this->postJson("/api/v1/runs/{$run->id}/cancel");

        $response->assertUnprocessable();
    }

    public function test_can_retry_failed_workflow(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();
        $job = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'dependencies' => [],
        ]);
        $run = WorkflowRun::factory()->failed()->create(['workflow_id' => $workflow->id]);

        JobExecution::factory()->failed()->create([
            'workflow_run_id' => $run->id,
            'workflow_job_id' => $job->id,
        ]);

        $response = $this->postJson("/api/v1/runs/{$run->id}/retry");

        $response->assertOk()
            ->assertJsonPath('message', 'Workflow retry initiated');

        $this->assertEquals(WorkflowRunStatus::Running, $run->fresh()->status);
    }

    public function test_cannot_retry_non_failed_workflow(): void
    {
        $run = WorkflowRun::factory()->running()->create();

        $response = $this->postJson("/api/v1/runs/{$run->id}/retry");

        $response->assertUnprocessable();
    }

    public function test_runs_list_is_paginated(): void
    {
        WorkflowRun::factory()->count(20)->create();

        $response = $this->getJson('/api/v1/runs?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('per_page', 5);
    }
}
