<?php

namespace Tests\Feature\Api;

use App\Models\ScheduledWorkflow;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_schedules(): void
    {
        $workflow = Workflow::factory()->create();
        ScheduledWorkflow::factory()->count(3)->create(['workflow_id' => $workflow->id]);

        $response = $this->getJson('/api/v1/schedules');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_can_filter_active_schedules(): void
    {
        $workflow = Workflow::factory()->create();
        ScheduledWorkflow::factory()->count(2)->create([
            'workflow_id' => $workflow->id,
            'is_active' => true,
        ]);
        ScheduledWorkflow::factory()->inactive()->create([
            'workflow_id' => $workflow->id,
        ]);

        $response = $this->getJson('/api/v1/schedules?active_only=true');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_can_create_schedule(): void
    {
        $workflow = Workflow::factory()->create();

        $response = $this->postJson('/api/v1/schedules', [
            'workflow_id' => $workflow->id,
            'cron_expression' => '0 * * * *',
            'description' => 'Run every hour',
            'context' => ['key' => 'value'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Schedule created successfully')
            ->assertJsonPath('data.cron_expression', '0 * * * *');

        $this->assertDatabaseHas('scheduled_workflows', [
            'workflow_id' => $workflow->id,
            'cron_expression' => '0 * * * *',
        ]);
    }

    public function test_cannot_create_schedule_with_invalid_cron(): void
    {
        $workflow = Workflow::factory()->create();

        $response = $this->postJson('/api/v1/schedules', [
            'workflow_id' => $workflow->id,
            'cron_expression' => 'invalid cron',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('error', 'Invalid cron expression');
    }

    public function test_can_get_schedule_details(): void
    {
        $schedule = ScheduledWorkflow::factory()->create();

        $response = $this->getJson("/api/v1/schedules/{$schedule->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $schedule->id)
            ->assertJsonStructure([
                'data',
                'meta' => ['cron_description', 'next_runs'],
            ]);
    }

    public function test_can_update_schedule(): void
    {
        $schedule = ScheduledWorkflow::factory()->create([
            'cron_expression' => '0 * * * *',
        ]);

        $response = $this->putJson("/api/v1/schedules/{$schedule->id}", [
            'cron_expression' => '*/30 * * * *',
            'description' => 'Updated description',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.cron_expression', '*/30 * * * *');

        $this->assertEquals('*/30 * * * *', $schedule->fresh()->cron_expression);
    }

    public function test_can_delete_schedule(): void
    {
        $schedule = ScheduledWorkflow::factory()->create();

        $response = $this->deleteJson("/api/v1/schedules/{$schedule->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Schedule deleted successfully');

        $this->assertDatabaseMissing('scheduled_workflows', ['id' => $schedule->id]);
    }

    public function test_can_toggle_schedule(): void
    {
        $schedule = ScheduledWorkflow::factory()->create(['is_active' => true]);

        $response = $this->postJson("/api/v1/schedules/{$schedule->id}/toggle");

        $response->assertOk()
            ->assertJsonPath('message', 'Schedule deactivated');

        $this->assertFalse($schedule->fresh()->is_active);

        // Toggle back
        $response = $this->postJson("/api/v1/schedules/{$schedule->id}/toggle");

        $response->assertOk()
            ->assertJsonPath('message', 'Schedule activated');

        $this->assertTrue($schedule->fresh()->is_active);
    }

    public function test_can_manually_trigger_schedule(): void
    {
        Queue::fake();

        $workflow = Workflow::factory()
            ->has(\App\Models\WorkflowJob::factory()->state(['dependencies' => []]), 'jobs')
            ->create(['is_active' => true]);

        $schedule = ScheduledWorkflow::factory()->create([
            'workflow_id' => $workflow->id,
            'context' => ['test_key' => 'test_value'],
        ]);

        $response = $this->postJson("/api/v1/schedules/{$schedule->id}/trigger");

        $response->assertOk()
            ->assertJsonPath('message', 'Workflow triggered successfully');

        $this->assertDatabaseHas('workflow_runs', [
            'workflow_id' => $workflow->id,
            'triggered_by' => 'manual_trigger',
        ]);
    }

    public function test_cannot_trigger_inactive_workflow(): void
    {
        $workflow = Workflow::factory()->inactive()->create();
        $schedule = ScheduledWorkflow::factory()->create([
            'workflow_id' => $workflow->id,
        ]);

        $response = $this->postJson("/api/v1/schedules/{$schedule->id}/trigger");

        $response->assertUnprocessable()
            ->assertJsonPath('error', 'Cannot trigger: workflow is inactive');
    }

    public function test_can_validate_cron_expression(): void
    {
        $response = $this->postJson('/api/v1/schedules/validate-cron', [
            'cron_expression' => '*/5 * * * *',
        ]);

        $response->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('description', 'Every 5 minutes')
            ->assertJsonCount(5, 'next_runs');
    }

    public function test_validate_cron_returns_invalid_for_bad_expression(): void
    {
        $response = $this->postJson('/api/v1/schedules/validate-cron', [
            'cron_expression' => 'not valid',
        ]);

        $response->assertOk()
            ->assertJsonPath('valid', false);
    }
}
