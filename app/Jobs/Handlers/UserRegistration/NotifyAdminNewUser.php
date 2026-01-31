<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Notifies admin about new user registration (only for premium trials).
 */
class NotifyAdminNewUser extends BaseJobHandler
{
    protected ?string $queue = 'notifications';

    public function handle(JobExecution $execution, array $context): array
    {
        $userData = $context['CreateUserAccount'] ?? [];
        $subscription = $context['SetupTrialSubscription'] ?? [];

        $this->logProgress($execution, 50, 'Preparing admin notification...');

        // Simulate notification
        usleep(50000);

        $this->logProgress($execution, 100, 'Admin notified');

        return [
            'notification_sent' => true,
            'channel' => 'slack',
            'message' => sprintf(
                'New premium trial signup: %s (%s)',
                $userData['name'] ?? 'Unknown',
                $userData['email'] ?? 'no-email'
            ),
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
