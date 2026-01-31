<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

class ValidateOrder extends BaseJobHandler
{
    protected ?string $queue = 'orders';

    public function handle(JobExecution $execution, array $context): array
    {
        $orderId = $context['order_id'] ?? null;
        
        if (!$orderId) {
            throw new \InvalidArgumentException('Order ID is required');
        }

        // Simulate order validation logic
        $this->logProgress($execution, 25, 'Fetching order details...');
        
        // In real app: $order = Order::findOrFail($orderId);
        $order = [
            'id' => $orderId,
            'customer_email' => $context['customer_email'] ?? 'customer@example.com',
            'items' => $context['items'] ?? [],
            'total' => $context['total'] ?? 0,
        ];

        $this->logProgress($execution, 50, 'Validating order items...');

        // Validate items exist and have stock
        $validatedItems = [];
        foreach ($order['items'] as $item) {
            // In real app: check inventory, validate prices, etc.
            $validatedItems[] = [
                'sku' => $item['sku'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'available' => true,
            ];
        }

        $this->logProgress($execution, 100, 'Order validated');

        return [
            'order' => $order,
            'validated_items' => $validatedItems,
            'validation_passed' => true,
            'validated_at' => now()->toIso8601String(),
        ];
    }
}
