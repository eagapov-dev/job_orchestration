<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;
use Illuminate\Support\Str;

class ProcessPayment extends BaseJobHandler
{
    protected ?string $queue = 'payments';
    protected ?int $timeout = 120;

    public function handle(JobExecution $execution, array $context): array
    {
        $order = $this->getFromContext($context, 'ValidateOrder.order');
        $total = $order['total'] ?? 0;

        if ($total <= 0) {
            throw new \InvalidArgumentException('Invalid order total');
        }

        $this->logProgress($execution, 20, 'Initiating payment...');

        // Get payment method from config or context
        $paymentMethod = $this->getConfig($execution, 'payment_gateway', 'stripe');

        $this->logProgress($execution, 50, "Processing via {$paymentMethod}...");

        // Simulate payment processing
        // In real app: integrate with Stripe, PayPal, etc.
        $transactionId = Str::uuid()->toString();
        
        // Simulate potential failure for demonstration
        if ($this->getConfig($execution, 'simulate_failure', false)) {
            throw new \RuntimeException('Payment gateway timeout');
        }

        $this->logProgress($execution, 100, 'Payment successful');

        return [
            'transaction_id' => $transactionId,
            'payment_method' => $paymentMethod,
            'amount' => $total,
            'currency' => 'USD',
            'status' => 'completed',
            'processed_at' => now()->toIso8601String(),
        ];
    }

    public function onFailure(JobExecution $execution, \Throwable $exception): bool
    {
        // Log payment failure for financial reconciliation
        \Log::critical('Payment processing failed', [
            'execution_id' => $execution->id,
            'order_id' => $execution->workflowRun->context['order_id'] ?? null,
            'error' => $exception->getMessage(),
        ]);

        // Return false to allow retry
        return false;
    }
}
