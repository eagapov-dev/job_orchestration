<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

class SendConfirmationEmail extends BaseJobHandler
{
    protected ?string $queue = 'notifications';

    public function handle(JobExecution $execution, array $context): array
    {
        $order = $this->getFromContext($context, 'ValidateOrder.order');
        $payment = $this->getFromContext($context, 'ProcessPayment');

        $email = $order['customer_email'];

        $this->logProgress($execution, 50, "Sending confirmation to {$email}...");

        // In real app: Mail::to($email)->send(new OrderConfirmation(...))
        
        $this->logProgress($execution, 100, 'Email sent');

        return [
            'email_sent_to' => $email,
            'template' => 'order_confirmation',
            'transaction_id' => $payment['transaction_id'],
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
