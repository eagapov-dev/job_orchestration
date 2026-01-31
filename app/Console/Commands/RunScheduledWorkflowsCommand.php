<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ScheduledWorkflow;
use App\Services\Execution\WorkflowExecutor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RunScheduledWorkflowsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'workflow:run-scheduled
                            {--dry-run : Show what would be run without executing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run all scheduled workflows that are due';

    public function __construct(
        private readonly WorkflowExecutor $executor
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dueSchedules = ScheduledWorkflow::query()
            ->with('workflow')
            ->active()
            ->get()
            ->filter(fn (ScheduledWorkflow $schedule) => $schedule->isDue());

        if ($dueSchedules->isEmpty()) {
            $this->info('No scheduled workflows are due.');
            return self::SUCCESS;
        }

        $this->info("Found {$dueSchedules->count()} scheduled workflow(s) to run.");

        foreach ($dueSchedules as $schedule) {
            $this->processSchedule($schedule);
        }

        return self::SUCCESS;
    }

    /**
     * Process a single scheduled workflow.
     */
    private function processSchedule(ScheduledWorkflow $schedule): void
    {
        $workflow = $schedule->workflow;

        if (!$workflow || !$workflow->is_active) {
            $this->warn("  Skipping schedule {$schedule->id}: Workflow is inactive or deleted.");
            return;
        }

        if ($this->option('dry-run')) {
            $this->line("  [DRY-RUN] Would run: {$workflow->name}");
            return;
        }

        try {
            $context = array_merge(
                $schedule->context ?? [],
                [
                    '_scheduled' => true,
                    '_schedule_id' => $schedule->id,
                    '_scheduled_at' => now()->toIso8601String(),
                ]
            );

            $run = $this->executor->start($workflow, $context, 'scheduler');

            $schedule->markAsRun();

            $this->info("  Started run {$run->id} for workflow: {$workflow->name}");

            Log::info('Scheduled workflow started', [
                'schedule_id' => $schedule->id,
                'workflow_id' => $workflow->id,
                'run_id' => $run->id,
            ]);

        } catch (\Throwable $e) {
            $this->error("  Failed to start workflow {$workflow->name}: {$e->getMessage()}");

            Log::error('Failed to start scheduled workflow', [
                'schedule_id' => $schedule->id,
                'workflow_id' => $workflow->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
