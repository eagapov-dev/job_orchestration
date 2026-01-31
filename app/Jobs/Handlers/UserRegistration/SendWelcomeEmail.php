<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Sends welcome email to new user.
 */
class SendWelcomeEmail extends BaseJobHandler
{
    protected ?string $queue = 'notifications';

    public function handle(JobExecution $execution, array $context): array
    {
        $userData = $context['CreateUserAccount'] ?? [];

        $this->logProgress($execution, 30, 'Preparing welcome email...');

        $this->logProgress($execution, 60, "Sending to {$userData['email']}...");

        // Simulate email sending
        usleep(200000);

        $this->logProgress($execution, 100, 'Welcome email sent');

        return [
            'email_sent' => true,
            'recipient' => $userData['email'],
            'template' => 'welcome',
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
