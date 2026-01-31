<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\WorkflowRunStatus;
use App\Models\JobExecution;
use App\Models\WorkflowEvent;
use App\Models\WorkflowRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class WorkflowCleanupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'workflow:cleanup
                            {--days= : Retention days (default from config)}
                            {--keep-failed : Keep failed workflow runs}
                            {--dry-run : Show what would be deleted}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleanup old workflow runs and related data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('orchestrator.cleanup', []);

        if (!($config['enabled'] ?? true)) {
            $this->warn('Workflow cleanup is disabled in configuration.');
            return self::SUCCESS;
        }

        $retentionDays = $this->option('days') ?? ($config['retention_days'] ?? 30);
        $keepFailed = $this->option('keep-failed') ?? ($config['keep_failed'] ?? true);
        $dryRun = $this->option('dry-run');

        $cutoffDate = now()->subDays((int) $retentionDays);

        $this->info("Cleaning up workflow data older than {$retentionDays} days (before {$cutoffDate})");

        if ($dryRun) {
            $this->warn('DRY RUN - No data will be deleted');
        }

        // Build query for runs to delete
        $query = WorkflowRun::query()
            ->whereIn('status', [
                WorkflowRunStatus::Completed,
                WorkflowRunStatus::Cancelled,
                ...($keepFailed ? [] : [WorkflowRunStatus::Failed]),
            ])
            ->where('created_at', '<', $cutoffDate);

        $runsToDelete = $query->count();
        $runIds = $query->pluck('id');

        if ($runsToDelete === 0) {
            $this->info('No workflow runs to cleanup.');
            return self::SUCCESS;
        }

        $this->info("Found {$runsToDelete} workflow runs to cleanup.");

        // Count related records
        $executionsCount = JobExecution::whereIn('workflow_run_id', $runIds)->count();
        $eventsCount = WorkflowEvent::whereIn('workflow_run_id', $runIds)->count();

        $this->info("  - {$executionsCount} job executions");
        $this->info("  - {$eventsCount} workflow events");

        if ($dryRun) {
            $this->info('DRY RUN complete. Use --no-dry-run to actually delete.');
            return self::SUCCESS;
        }

        // Perform cleanup in transaction
        DB::transaction(function () use ($runIds) {
            // Delete events first (references job_executions)
            WorkflowEvent::whereIn('workflow_run_id', $runIds)->delete();

            // Delete job executions
            JobExecution::whereIn('workflow_run_id', $runIds)->delete();

            // Delete workflow runs
            WorkflowRun::whereIn('id', $runIds)->delete();
        });

        $this->info("Cleanup complete!");
        $this->info("  Deleted: {$runsToDelete} runs, {$executionsCount} executions, {$eventsCount} events");

        return self::SUCCESS;
    }
}
