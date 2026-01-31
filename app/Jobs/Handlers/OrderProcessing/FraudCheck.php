<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\OrderProcessing;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Fraud check - only runs for high-value orders.
 * Configured with condition: total > 1000
 */
class FraudCheck extends BaseJobHandler
{
    protected ?string $queue = 'fraud';
    protected ?int $timeout = 60;

    public function handle(JobExecution $execution, array $context): array
    {
        $order = $this->getFromContext($context, 'ValidateOrder.order');

        $this->logProgress($execution, 20, 'Analyzing order patterns...');

        // In real app: call fraud detection service
        $riskScore = $this->calculateRiskScore($order);

        $this->logProgress($execution, 60, 'Checking blocklists...');

        // Check various fraud indicators
        $checks = [
            'ip_reputation' => 'pass',
            'email_domain' => 'pass',
            'velocity_check' => 'pass',
            'address_verification' => 'pass',
        ];

        $this->logProgress($execution, 100, 'Fraud check complete');

        $passed = $riskScore < 0.7;

        if (!$passed) {
            throw new \RuntimeException("Order flagged for fraud review. Risk score: {$riskScore}");
        }

        return [
            'risk_score' => $riskScore,
            'checks' => $checks,
            'passed' => $passed,
            'requires_manual_review' => $riskScore > 0.5,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    private function calculateRiskScore(array $order): float
    {
        // Simplified risk scoring
        // In real app: ML model, third-party service, etc.
        $score = 0.1;

        // Higher amounts = higher risk
        if ($order['total'] > 5000) {
            $score += 0.2;
        }

        // Many items = slightly higher risk
        if (count($order['items']) > 10) {
            $score += 0.1;
        }

        return min($score, 1.0);
    }

    public function onFailure(JobExecution $execution, \Throwable $exception): bool
    {
        // Fraud failures should not retry automatically
        // Human review required
        \Log::alert('Order flagged for fraud', [
            'execution_id' => $execution->id,
            'order_id' => $execution->workflowRun->context['order_id'] ?? null,
            'reason' => $exception->getMessage(),
        ]);

        // Return true to prevent retry
        return true;
    }
}
