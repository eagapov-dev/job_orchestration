<?php

namespace Tests\Feature\Workflow;

use App\Enums\JobExecutionStatus;
use App\Models\JobExecution;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ConditionalExecutionTest extends TestCase
{
    use RefreshDatabase;

    private WorkflowExecutor $executor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->executor = app(WorkflowExecutor::class);
    }

    public function test_job_with_condition_equals(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'type', 'operator' => 'equals', 'value' => 'premium'],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['type' => 'premium']));
        $this->assertFalse($job->shouldExecute(['type' => 'basic']));
    }

    public function test_job_with_condition_greater_than(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'amount', 'operator' => '>', 'value' => 1000],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['amount' => 2000]));
        $this->assertFalse($job->shouldExecute(['amount' => 500]));
        $this->assertFalse($job->shouldExecute(['amount' => 1000]));
    }

    public function test_job_with_condition_less_than(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'priority', 'operator' => '<', 'value' => 5],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['priority' => 3]));
        $this->assertFalse($job->shouldExecute(['priority' => 10]));
    }

    public function test_job_with_condition_in_array(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'status', 'operator' => 'in', 'value' => ['active', 'pending']],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['status' => 'active']));
        $this->assertTrue($job->shouldExecute(['status' => 'pending']));
        $this->assertFalse($job->shouldExecute(['status' => 'cancelled']));
    }

    public function test_job_with_condition_not_in_array(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'status', 'operator' => 'not_in', 'value' => ['cancelled', 'failed']],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['status' => 'active']));
        $this->assertFalse($job->shouldExecute(['status' => 'cancelled']));
    }

    public function test_job_with_condition_contains(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'email', 'operator' => 'contains', 'value' => '@company.com'],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['email' => 'user@company.com']));
        $this->assertFalse($job->shouldExecute(['email' => 'user@gmail.com']));
    }

    public function test_job_with_condition_is_null(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'discount', 'operator' => 'is_null', 'value' => true],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['discount' => null]));
        $this->assertTrue($job->shouldExecute([])); // Field missing = null
        $this->assertFalse($job->shouldExecute(['discount' => 0]));
    }

    public function test_job_with_condition_is_not_null(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'coupon', 'operator' => 'is_not_null', 'value' => true],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['coupon' => 'SAVE10']));
        $this->assertFalse($job->shouldExecute(['coupon' => null]));
        $this->assertFalse($job->shouldExecute([]));
    }

    public function test_job_with_condition_is_true(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'is_premium', 'operator' => 'is_true', 'value' => true],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['is_premium' => true]));
        $this->assertFalse($job->shouldExecute(['is_premium' => false]));
    }

    public function test_job_with_condition_is_false(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'is_test', 'operator' => 'is_false', 'value' => true],
            ],
        ]);

        $this->assertTrue($job->shouldExecute(['is_test' => false]));
        $this->assertFalse($job->shouldExecute(['is_test' => true]));
    }

    public function test_multiple_conditions_use_and_logic(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'amount', 'operator' => '>', 'value' => 100],
                ['field' => 'type', 'operator' => 'equals', 'value' => 'premium'],
            ],
        ]);

        // Both conditions met
        $this->assertTrue($job->shouldExecute([
            'amount' => 200,
            'type' => 'premium',
        ]));

        // Only first condition met
        $this->assertFalse($job->shouldExecute([
            'amount' => 200,
            'type' => 'basic',
        ]));

        // Only second condition met
        $this->assertFalse($job->shouldExecute([
            'amount' => 50,
            'type' => 'premium',
        ]));

        // Neither condition met
        $this->assertFalse($job->shouldExecute([
            'amount' => 50,
            'type' => 'basic',
        ]));
    }

    public function test_dot_notation_for_nested_context(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'user.type', 'operator' => 'equals', 'value' => 'admin'],
            ],
        ]);

        $this->assertTrue($job->shouldExecute([
            'user' => ['type' => 'admin', 'name' => 'John'],
        ]));

        $this->assertFalse($job->shouldExecute([
            'user' => ['type' => 'guest', 'name' => 'Jane'],
        ]));
    }

    public function test_accessing_previous_job_output(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [
                ['field' => 'ValidateOrder.is_valid', 'operator' => 'is_true', 'value' => true],
            ],
        ]);

        $this->assertTrue($job->shouldExecute([
            'ValidateOrder' => ['is_valid' => true, 'total' => 100],
        ]));

        $this->assertFalse($job->shouldExecute([
            'ValidateOrder' => ['is_valid' => false],
        ]));
    }

    public function test_job_without_conditions_always_executes(): void
    {
        $job = WorkflowJob::factory()->make([
            'conditions' => [],
        ]);

        $this->assertTrue($job->shouldExecute([]));
        $this->assertTrue($job->shouldExecute(['any' => 'data']));
    }
}
