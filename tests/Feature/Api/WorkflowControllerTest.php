<?php

namespace Tests\Feature\Api;

use App\Enums\WorkflowRunStatus;
use App\Models\Workflow;
use App\Models\WorkflowJob;
use App\Models\WorkflowRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WorkflowControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_workflows(): void
    {
        Workflow::factory()->count(3)->create(['is_active' => true]);
        Workflow::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/v1/workflows');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_can_list_all_workflows_including_inactive(): void
    {
        Workflow::factory()->count(3)->create(['is_active' => true]);
        Workflow::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/v1/workflows?active_only=false');

        $response->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_can_get_workflow_details(): void
    {
        $workflow = Workflow::factory()
            ->has(WorkflowJob::factory()->count(3), 'jobs')
            ->create();

        $response = $this->getJson("/api/v1/workflows/{$workflow->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $workflow->id)
            ->assertJsonCount(3, 'data.jobs');
    }

    public function test_can_get_workflow_dag(): void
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

        $response = $this->getJson("/api/v1/workflows/{$workflow->id}/dag");

        $response->assertOk()
            ->assertJsonCount(2, 'nodes')
            ->assertJsonCount(1, 'edges')
            ->assertJsonPath('edges.0.from', $job1->id)
            ->assertJsonPath('edges.0.to', $job2->id);
    }

    public function test_can_start_workflow(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()
            ->has(WorkflowJob::factory()->state(['dependencies' => []]), 'jobs')
            ->create(['is_active' => true]);

        $response = $this->postJson("/api/v1/workflows/{$workflow->id}/start", [
            'context' => ['order_id' => 'TEST-001'],
            'triggered_by' => 'test',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Workflow started successfully');

        $this->assertDatabaseHas('workflow_runs', [
            'workflow_id' => $workflow->id,
            'status' => WorkflowRunStatus::Running,
            'triggered_by' => 'test',
        ]);
    }

    public function test_cannot_start_inactive_workflow(): void
    {
        $workflow = Workflow::factory()->create(['is_active' => false]);

        $response = $this->postJson("/api/v1/workflows/{$workflow->id}/start", [
            'context' => [],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('error', 'Workflow is not active');
    }

    public function test_can_toggle_workflow_status(): void
    {
        $workflow = Workflow::factory()->create(['is_active' => true]);

        $response = $this->postJson("/api/v1/workflows/{$workflow->id}/toggle");

        $response->assertOk();
        $this->assertFalse($workflow->fresh()->is_active);

        $response = $this->postJson("/api/v1/workflows/{$workflow->id}/toggle");
        $this->assertTrue($workflow->fresh()->is_active);
    }

    public function test_can_delete_workflow(): void
    {
        $workflow = Workflow::factory()->create();

        $response = $this->deleteJson("/api/v1/workflows/{$workflow->id}");

        $response->assertOk();
        $this->assertSoftDeleted('workflows', ['id' => $workflow->id]);
    }

    public function test_workflow_not_found_returns_404(): void
    {
        $response = $this->getJson('/api/v1/workflows/non-existent-uuid');

        $response->assertNotFound();
    }

    public function test_workflow_list_is_paginated(): void
    {
        Workflow::factory()->count(20)->create();

        $response = $this->getJson('/api/v1/workflows?per_page=5');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('per_page', 5)
            ->assertJsonPath('total', 20);
    }
}
