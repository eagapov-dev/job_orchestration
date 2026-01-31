<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Tracks signup event in analytics.
 */
class TrackSignupAnalytics extends BaseJobHandler
{
    protected ?string $queue = 'analytics';

    public function handle(JobExecution $execution, array $context): array
    {
        $userData = $context['CreateUserAccount'] ?? [];
        $source = $context['signup_source'] ?? 'organic';

        $this->logProgress($execution, 50, 'Sending analytics event...');

        // Simulate analytics call
        usleep(50000);

        $this->logProgress($execution, 100, 'Analytics tracked');

        return [
            'event' => 'user_signup',
            'user_id' => $userData['user_id'] ?? null,
            'source' => $source,
            'timestamp' => now()->toIso8601String(),
            'properties' => [
                'email_domain' => explode('@', $userData['email'] ?? '')[1] ?? 'unknown',
            ],
        ];
    }
}
