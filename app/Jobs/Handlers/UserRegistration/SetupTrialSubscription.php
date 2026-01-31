<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Sets up trial subscription for new user.
 */
class SetupTrialSubscription extends BaseJobHandler
{
    protected ?string $queue = 'default';
    protected ?int $timeout = 60;

    public function handle(JobExecution $execution, array $context): array
    {
        $userData = $context['CreateUserAccount'] ?? [];
        $plan = $context['plan'] ?? 'trial';

        $this->logProgress($execution, 30, 'Creating subscription record...');

        // Simulate subscription setup
        usleep(100000);

        $this->logProgress($execution, 70, 'Activating trial period...');

        $trialDays = $plan === 'premium_trial' ? 30 : 14;

        $this->logProgress($execution, 100, 'Trial activated');

        return [
            'subscription_id' => 'SUB-' . strtoupper(uniqid()),
            'plan' => $plan,
            'trial_days' => $trialDays,
            'trial_ends_at' => now()->addDays($trialDays)->toIso8601String(),
            'features' => ['basic', 'export', 'api_access'],
        ];
    }
}
