<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\WorkflowRunStatus;
use App\Models\WorkflowRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WorkflowMetricsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'workflow:metrics';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate and cache workflow metrics';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $metrics = [
            'total_runs' => WorkflowRun::count(),
            'running' => WorkflowRun::where('status', WorkflowRunStatus::Running)->count(),
            'pending' => WorkflowRun::where('status', WorkflowRunStatus::Pending)->count(),
            'completed_24h' => WorkflowRun::where('status', WorkflowRunStatus::Completed)
                ->where('completed_at', '>=', now()->subDay())
                ->count(),
            'failed_24h' => WorkflowRun::where('status', WorkflowRunStatus::Failed)
                ->where('completed_at', '>=', now()->subDay())
                ->count(),
            'success_rate_24h' => $this->calculateSuccessRate(),
            'avg_duration_ms' => $this->calculateAvgDuration(),
            'calculated_at' => now()->toIso8601String(),
        ];

        Cache::put('workflow:metrics', $metrics, now()->addMinutes(5));

        $this->info('Workflow metrics calculated:');
        $this->table(
            ['Metric', 'Value'],
            collect($metrics)->map(fn ($value, $key) => [$key, $value])->toArray()
        );

        return self::SUCCESS;
    }

    /**
     * Calculate success rate for last 24 hours.
     */
    private function calculateSuccessRate(): float
    {
        $completed = WorkflowRun::where('status', WorkflowRunStatus::Completed)
            ->where('completed_at', '>=', now()->subDay())
            ->count();

        $total = WorkflowRun::whereIn('status', [
            WorkflowRunStatus::Completed,
            WorkflowRunStatus::Failed,
        ])
            ->where('completed_at', '>=', now()->subDay())
            ->count();

        if ($total === 0) {
            return 100.0;
        }

        return round(($completed / $total) * 100, 2);
    }

    /**
     * Calculate average duration for completed workflows.
     */
    private function calculateAvgDuration(): ?float
    {
        $avg = WorkflowRun::where('status', WorkflowRunStatus::Completed)
            ->where('completed_at', '>=', now()->subDay())
            ->whereNotNull('started_at')
            ->whereNotNull('completed_at')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (completed_at - started_at)) * 1000) as avg_ms')
            ->value('avg_ms');

        return $avg ? round((float) $avg, 2) : null;
    }
}
