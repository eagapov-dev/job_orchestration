<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\WorkflowRun;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkflowRunCompleted implements ShouldBroadcast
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
        return 'workflow.completed';
    }

    public function broadcastWith(): array
    {
        $completedAt = $this->run->completed_at;
        
        return [
            'run_id' => $this->run->id,
            'workflow_id' => $this->run->workflow_id,
            'workflow_name' => $this->run->workflow->name,
            'started_at' => $this->run->started_at?->toIso8601String(),
            'completed_at' => $completedAt?->toIso8601String(),
            'duration_ms' => $this->run->getDurationMs(),
            'stats' => $this->run->getStats(),
        ];
    }
}
