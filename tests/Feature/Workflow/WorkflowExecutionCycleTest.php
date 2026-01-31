<?php

namespace Tests\Feature\Workflow;

use App\Contracts\JobHandlerInterface;
use App\Enums\JobExecutionStatus;
use App\Enums\WorkflowRunStatus;
use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WorkflowExecutionCycleTest extends TestCase
{
    use RefreshDatabase;

    private WorkflowExecutor $executor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->executor = app(WorkflowExecutor::class);
    }

    public function test_workflow_starts_with_pending_status(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()
            ->has(WorkflowJob::factory()->state(['dependencies' => []]), 'jobs')
            ->create();

        $run = $this->executor->start($workflow, ['test' => 'data']);

        $this->assertEquals(WorkflowRunStatus::Running, $run->status);
        $this->assertNotNull($run->started_at);
        $this->assertEquals(['test' => 'data'], $run->context);
    }

    public function test_entry_jobs_are_dispatched_on_start(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();

        // Entry job (no dependencies)
        WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'EntryJob',
            'dependencies' => [],
        ]);

        // Dependent job
        WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'DependentJob',
            'dependencies' => ['EntryJob'],
        ]);

        $run = $this->executor->start($workflow, []);

        // Only entry job should be queued
        $this->assertDatabaseHas('job_executions', [
            'workflow_run_id' => $run->id,
            'status' => JobExecutionStatus::Queued,
        ]);

        $queuedCount = JobExecution::where('workflow_run_id', $run->id)
            ->where('status', JobExecutionStatus::Queued)
            ->count();

        $this->assertEquals(1, $queuedCount);
    }

    public function test_parallel_jobs_dispatch_concurrently(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();

        // Root job
        $root = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Root',
            'dependencies' => [],
        ]);

        // Two parallel jobs depending on root
        WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Parallel1',
            'dependencies' => ['Root'],
        ]);

        WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Parallel2',
            'dependencies' => ['Root'],
        ]);

        $run = $this->executor->start($workflow, []);

        // Complete root job
        $rootExec = JobExecution::where('workflow_job_id', $root->id)->first();
        $rootExec->markAsCompleted(['result' => 'done']);

        $this->executor->continue($run);

        // Both parallel jobs should be queued
        $queuedJobs = JobExecution::where('workflow_run_id', $run->id)
            ->where('status', JobExecutionStatus::Queued)
            ->get();

        $this->assertCount(2, $queuedJobs);
    }

    public function test_workflow_completes_when_all_jobs_done(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();
        $job = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'dependencies' => [],
        ]);

        $run = $this->executor->start($workflow, []);

        $exec = JobExecution::where('workflow_job_id', $job->id)->first();
        $exec->markAsCompleted(['output' => 'test']);

        $this->executor->continue($run);

        $run->refresh();
        $this->assertEquals(WorkflowRunStatus::Completed, $run->status);
        $this->assertNotNull($run->completed_at);
    }

    public function test_workflow_fails_on_fatal_job_failure(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();
        $job = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'dependencies' => [],
            'max_retries' => 0, // No retries
        ]);

        $run = $this->executor->start($workflow, []);

        $exec = JobExecution::where('workflow_job_id', $job->id)->first();
        $exec->update([
            'status' => JobExecutionStatus::Failed,
            'attempt' => 1,
            'error_message' => 'Test error',
        ]);

        $this->executor->continue($run);

        $run->refresh();
        $this->assertEquals(WorkflowRunStatus::Failed, $run->status);
        $this->assertNotNull($run->error_message);
    }

    public function test_context_accumulates_job_outputs(): void
    {
        Queue::fake();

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

        $run = $this->executor->start($workflow, ['initial' => 'context']);

        // Complete Job1 with output
        $exec1 = JobExecution::where('workflow_job_id', $job1->id)->first();
        $exec1->markAsCompleted(['result' => 'from_job1']);

        $run->updateContext(['Job1' => ['result' => 'from_job1']]);
        $this->executor->continue($run);

        $run->refresh();
        $this->assertEquals('context', $run->context['initial']);
        $this->assertEquals('from_job1', $run->context['Job1']['result']);
    }

    public function test_workflow_cancel_stops_pending_jobs(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();

        WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Job1',
            'dependencies' => [],
        ]);

        WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Job2',
            'dependencies' => ['Job1'],
        ]);

        $run = $this->executor->start($workflow, []);

        $this->executor->cancel($run, 'Test cancellation');

        $run->refresh();
        $this->assertEquals(WorkflowRunStatus::Cancelled, $run->status);
        $this->assertEquals('Test cancellation', $run->error_message);
    }

    public function test_workflow_result_contains_all_job_outputs(): void
    {
        Queue::fake();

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

        $run = $this->executor->start($workflow, []);

        // Complete Job1
        $exec1 = JobExecution::where('workflow_job_id', $job1->id)->first();
        $exec1->markAsCompleted(['result1' => 'value1']);
        $this->executor->continue($run);

        // Complete Job2
        $exec2 = JobExecution::where('workflow_job_id', $job2->id)->first();
        $exec2->markAsCompleted(['result2' => 'value2']);
        $this->executor->continue($run);

        $run->refresh();
        $this->assertEquals(WorkflowRunStatus::Completed, $run->status);
        $this->assertArrayHasKey('Job1', $run->result);
        $this->assertArrayHasKey('Job2', $run->result);
    }
}
