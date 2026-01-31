<?php

namespace Tests\Feature\Retry;

use App\Enums\JobExecutionStatus;
use App\Enums\RetryStrategy;
use App\Enums\WorkflowRunStatus;
use App\Models\JobExecution;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use App\Models\WorkflowRun;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RetryMechanismTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_can_retry_when_under_max_retries(): void
    {
        $job = WorkflowJob::factory()->make(['max_retries' => 3]);

        $execution = JobExecution::factory()->make([
            'attempt' => 1,
            'status' => JobExecutionStatus::Failed,
        ]);
        $execution->setRelation('workflowJob', $job);

        $this->assertTrue($execution->canRetry());
    }

    public function test_job_cannot_retry_after_max_retries(): void
    {
        $job = WorkflowJob::factory()->make(['max_retries' => 3]);

        $execution = JobExecution::factory()->make([
            'attempt' => 3,
            'status' => JobExecutionStatus::Failed,
        ]);
        $execution->setRelation('workflowJob', $job);

        $this->assertFalse($execution->canRetry());
    }

    public function test_fixed_retry_delay(): void
    {
        $job = WorkflowJob::factory()->make([
            'retry_strategy' => RetryStrategy::Fixed->value,
            'retry_delay' => 60,
        ]);

        // All attempts should have ~60 second delay (±10% jitter)
        $delay1 = $job->getRetryDelay(1);
        $delay2 = $job->getRetryDelay(2);
        $delay3 = $job->getRetryDelay(3);

        $this->assertEqualsWithDelta(60, $delay1, 10);
        $this->assertEqualsWithDelta(60, $delay2, 10);
        $this->assertEqualsWithDelta(60, $delay3, 10);
    }

    public function test_linear_retry_delay(): void
    {
        $job = WorkflowJob::factory()->make([
            'retry_strategy' => RetryStrategy::Linear->value,
            'retry_delay' => 30,
        ]);

        // Delay increases linearly: 30, 60, 90, 120...
        $delay1 = $job->getRetryDelay(1);
        $delay2 = $job->getRetryDelay(2);
        $delay3 = $job->getRetryDelay(3);

        $this->assertEqualsWithDelta(30, $delay1, 5);
        $this->assertEqualsWithDelta(60, $delay2, 10);
        $this->assertEqualsWithDelta(90, $delay3, 15);
    }

    public function test_exponential_retry_delay(): void
    {
        $job = WorkflowJob::factory()->make([
            'retry_strategy' => RetryStrategy::Exponential->value,
            'retry_delay' => 10,
        ]);

        // Delay increases exponentially: 10, 20, 40, 80...
        $delay1 = $job->getRetryDelay(1);
        $delay2 = $job->getRetryDelay(2);
        $delay3 = $job->getRetryDelay(3);
        $delay4 = $job->getRetryDelay(4);

        $this->assertEqualsWithDelta(10, $delay1, 2);
        $this->assertEqualsWithDelta(20, $delay2, 4);
        $this->assertEqualsWithDelta(40, $delay3, 8);
        $this->assertEqualsWithDelta(80, $delay4, 16);
    }

    public function test_retry_delay_is_capped(): void
    {
        $job = WorkflowJob::factory()->make([
            'retry_strategy' => RetryStrategy::Exponential->value,
            'retry_delay' => 1000,
        ]);

        // Even with high attempt, delay should be capped at max (3600 default)
        $delay = $job->getRetryDelay(10);

        $this->assertLessThanOrEqual(3600 * 1.1, $delay); // Allow for jitter
    }

    public function test_create_retry_increments_attempt(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();
        $job = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'max_retries' => 3,
        ]);
        $run = WorkflowRun::factory()->running()->create([
            'workflow_id' => $workflow->id,
        ]);

        $execution = JobExecution::factory()->failed()->create([
            'workflow_run_id' => $run->id,
            'workflow_job_id' => $job->id,
            'attempt' => 1,
        ]);

        $retry = $execution->createRetry();

        $this->assertEquals(2, $retry->attempt);
        $this->assertEquals(JobExecutionStatus::Pending, $retry->status);
        $this->assertEquals($execution->workflow_run_id, $retry->workflow_run_id);
        $this->assertEquals($execution->workflow_job_id, $retry->workflow_job_id);
    }

    public function test_workflow_retry_restarts_failed_jobs(): void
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
            'max_retries' => 3,
        ]);

        $run = WorkflowRun::factory()->failed()->create([
            'workflow_id' => $workflow->id,
        ]);

        // Job1 completed
        JobExecution::factory()->completed()->create([
            'workflow_run_id' => $run->id,
            'workflow_job_id' => $job1->id,
        ]);

        // Job2 failed after exhausting retries
        JobExecution::factory()->failed()->create([
            'workflow_run_id' => $run->id,
            'workflow_job_id' => $job2->id,
            'attempt' => 3,
        ]);

        $executor = app(WorkflowExecutor::class);
        $executor->retry($run);

        $run->refresh();
        $this->assertEquals(WorkflowRunStatus::Running, $run->status);
        $this->assertEquals(1, $run->retry_count);

        // Should have new pending execution for job2
        $newExecution = JobExecution::where('workflow_run_id', $run->id)
            ->where('workflow_job_id', $job2->id)
            ->where('attempt', 4)
            ->first();

        $this->assertNotNull($newExecution);
        $this->assertEquals(JobExecutionStatus::Pending, $newExecution->status);
    }

    public function test_workflow_continues_after_successful_retry(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()->create();
        $job1 = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Job1',
            'dependencies' => [],
            'max_retries' => 3,
        ]);
        $job2 = WorkflowJob::factory()->create([
            'workflow_id' => $workflow->id,
            'name' => 'Job2',
            'dependencies' => ['Job1'],
        ]);

        $executor = app(WorkflowExecutor::class);
        $run = $executor->start($workflow, []);

        // First execution fails
        $exec1 = JobExecution::where('workflow_job_id', $job1->id)->first();
        $exec1->update([
            'status' => JobExecutionStatus::Failed,
            'error_message' => 'Temporary error',
        ]);

        // Create retry
        $retry = $exec1->createRetry();
        $retry->markAsCompleted(['result' => 'success']);

        $executor->continue($run);

        // Job2 should now be queued
        $job2Exec = JobExecution::where('workflow_job_id', $job2->id)->first();
        $this->assertNotNull($job2Exec);
    }
}
