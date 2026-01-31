<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\WorkflowRun;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkflowRunFailed implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly WorkflowRun $run
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('workflow.' . $this->run->workflow_id),
            new Channel('workflow-run.' . $this->run->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'workflow.failed';
    }

    public function broadcastWith(): array
    {
        return [
            'run_id' => $this->run->id,
            'workflow_id' => $this->run->workflow_id,
            'workflow_name' => $this->run->workflow->name,
            'error_message' => $this->run->error_message,
            'started_at' => $this->run->started_at?->toIso8601String(),
            'failed_at' => $this->run->completed_at?->toIso8601String(),
            'duration_ms' => $this->run->getDurationMs(),
        ];
    }
}
