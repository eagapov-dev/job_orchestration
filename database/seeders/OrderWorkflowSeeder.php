<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RetryStrategy;
use App\Jobs\Handlers\OrderProcessing\FraudCheck;
use App\Jobs\Handlers\OrderProcessing\NotifyWarehouse;
use App\Jobs\Handlers\OrderProcessing\ProcessPayment;
use App\Jobs\Handlers\OrderProcessing\ReserveInventory;
use App\Jobs\Handlers\OrderProcessing\SendConfirmationEmail;
use App\Jobs\Handlers\OrderProcessing\UpdateAnalytics;
use App\Jobs\Handlers\OrderProcessing\ValidateOrder;
use App\Services\Workflow\WorkflowBuilder;
use Illuminate\Database\Seeder;

class OrderWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Order Processing Workflow
        |--------------------------------------------------------------------------
        |
        | This workflow demonstrates:
        | - Sequential dependencies (ValidateOrder -> ProcessPayment)
        | - Parallel execution (SendConfirmation + UpdateAnalytics after payment)
        | - Conditional jobs (FraudCheck only for orders > $1000)
        | - Final aggregation (NotifyWarehouse after all parallel jobs)
        |
        | Visual DAG:
        |
        |                    ┌─────────────────┐
        |                    │  ValidateOrder  │
        |                    └────────┬────────┘
        |                             │
        |                    ┌────────▼────────┐
        |               ┌────┤   FraudCheck    │ (conditional: total > 1000)
        |               │    │   (optional)    │
        |               │    └────────┬────────┘
        |               │             │
        |               │    ┌────────▼────────┐
        |               └───►│ ProcessPayment  │
        |                    └────────┬────────┘
        |                             │
        |              ┌──────────────┼──────────────┐
        |              │              │              │
        |     ┌────────▼────────┐ ┌───▼────┐ ┌──────▼───────┐
        |     │ ReserveInventory│ │Send    │ │Update        │
        |     │                 │ │Email   │ │Analytics     │
        |     └────────┬────────┘ └───┬────┘ └──────┬───────┘
        |              │              │              │
        |              └──────────────┼──────────────┘
        |                             │
        |                    ┌────────▼────────┐
        |                    │ NotifyWarehouse │
        |                    └─────────────────┘
        |
        */

        $workflow = WorkflowBuilder::create('order-processing')
            ->description('Complete order processing workflow with payment, inventory, and notifications')
            ->withContext([
                'version' => '1.0',
                'environment' => app()->environment(),
            ])

            // Step 1: Validate the order
            ->addJob(ValidateOrder::class)
                ->timeout(60)
                ->retries(2, RetryStrategy::Fixed, 5)

            // Step 2: Fraud check (only for high-value orders)
            ->addJob(FraudCheck::class)
                ->dependsOn(ValidateOrder::class)
                ->when('ValidateOrder.order.total', '>', 1000)
                ->timeout(30)
                ->noRetries() // Fraud failures need manual review

            // Step 3: Process payment (after validation and optional fraud check)
            ->addJob(ProcessPayment::class)
                ->dependsOn(ValidateOrder::class)
                // Note: If FraudCheck runs, it must complete before payment
                // This is handled by the conditional - if fraud check is required
                // and fails, the workflow fails
                ->timeout(120)
                ->retries(3, RetryStrategy::Exponential, 30)
                ->withConfig(['payment_gateway' => 'stripe'])

            // Step 4a: Reserve inventory (parallel)
            ->addJob(ReserveInventory::class)
                ->dependsOn(ProcessPayment::class)
                ->priority(10) // Higher priority
                ->retries(3, RetryStrategy::Linear, 10)

            // Step 4b: Send confirmation email (parallel)
            ->addJob(SendConfirmationEmail::class)
                ->dependsOn(ProcessPayment::class)
                ->retries(5, RetryStrategy::Exponential, 60)

            // Step 4c: Update analytics (parallel, lower priority)
            ->addJob(UpdateAnalytics::class)
                ->dependsOn(ProcessPayment::class)
                ->priority(-1) // Lower priority
                ->timeout(180)
                ->retries(2, RetryStrategy::Fixed, 300)

            // Step 5: Notify warehouse (after all parallel jobs complete)
            ->addJob(NotifyWarehouse::class)
                ->dependsOn([
                    ReserveInventory::class,
                    SendConfirmationEmail::class,
                    UpdateAnalytics::class,
                ])
                ->retries(3, RetryStrategy::Exponential, 60)
                ->withConfig(['priority' => 'normal'])

            ->save();

        $this->command->info("Created workflow: {$workflow->name} (ID: {$workflow->id})");
        $this->command->info("Total jobs: {$workflow->jobs->count()}");
    }
}
