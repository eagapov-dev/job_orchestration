<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

class ReserveInventory extends BaseJobHandler
{
    protected ?string $queue = 'inventory';

    public function handle(JobExecution $execution, array $context): array
    {
        $items = $this->getFromContext($context, 'ValidateOrder.validated_items', []);
        
        $this->logProgress($execution, 10, 'Starting inventory reservation...');

        $reservations = [];
        $totalItems = count($items);

        foreach ($items as $index => $item) {
            // In real app: lock inventory row, decrement stock
            $reservations[] = [
                'sku' => $item['sku'],
                'quantity' => $item['quantity'],
                'warehouse' => 'WH-001', // In real app: determine best warehouse
                'reserved_at' => now()->toIso8601String(),
            ];

            $progress = (int) (($index + 1) / $totalItems * 90) + 10;
            $this->logProgress($execution, $progress, "Reserved {$item['sku']}");
        }

        $this->logProgress($execution, 100, 'All inventory reserved');

        return [
            'reservations' => $reservations,
            'total_items_reserved' => count($reservations),
        ];
    }

    public function onFailure(JobExecution $execution, \Throwable $exception): bool
    {
        // Roll back any partial reservations
        \Log::warning('Inventory reservation failed, initiating rollback', [
            'execution_id' => $execution->id,
        ]);

        // In real app: release any locked inventory
        
        return false;
    }
}
