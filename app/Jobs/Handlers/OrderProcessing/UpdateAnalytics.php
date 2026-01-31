<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

class UpdateAnalytics extends BaseJobHandler
{
    protected ?string $queue = 'analytics';
    
    // Analytics can take longer
    protected ?int $timeout = 180;

    public function handle(JobExecution $execution, array $context): array
    {
        $order = $this->getFromContext($context, 'ValidateOrder.order');
        $payment = $this->getFromContext($context, 'ProcessPayment');

        $this->logProgress($execution, 20, 'Aggregating order data...');

        // In real app: update various analytics systems
        $metrics = [
            'order_value' => $order['total'],
            'items_count' => count($order['items']),
            'payment_method' => $payment['payment_method'],
            'processing_time_ms' => $execution->workflowRun->getDurationMs(),
        ];

        $this->logProgress($execution, 50, 'Updating dashboards...');

        // In real app: send to analytics service (Segment, Mixpanel, etc.)
        
        $this->logProgress($execution, 80, 'Updating reports...');

        // In real app: update internal reporting database

        $this->logProgress($execution, 100, 'Analytics updated');

        return [
            'metrics_recorded' => $metrics,
            'dashboards_updated' => ['sales', 'operations', 'finance'],
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
