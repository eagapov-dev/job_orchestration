<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

class NotifyWarehouse extends BaseJobHandler
{
    protected ?string $queue = 'warehouse';

    public function handle(JobExecution $execution, array $context): array
    {
        $order = $this->getFromContext($context, 'ValidateOrder.order');
        $reservations = $this->getFromContext($context, 'ReserveInventory.reservations', []);

        $this->logProgress($execution, 30, 'Preparing fulfillment request...');

        // Group items by warehouse
        $warehouseOrders = collect($reservations)->groupBy('warehouse');

        $this->logProgress($execution, 60, 'Sending to warehouse systems...');

        $fulfillmentRequests = [];
        foreach ($warehouseOrders as $warehouse => $items) {
            // In real app: send to warehouse management system
            $fulfillmentRequests[] = [
                'warehouse' => $warehouse,
                'order_id' => $order['id'],
                'items' => $items->toArray(),
                'priority' => $this->getConfig($execution, 'priority', 'normal'),
                'requested_at' => now()->toIso8601String(),
            ];
        }

        $this->logProgress($execution, 100, 'Warehouse notified');

        return [
            'fulfillment_requests' => $fulfillmentRequests,
            'warehouses_notified' => $warehouseOrders->keys()->toArray(),
        ];
    }
}
