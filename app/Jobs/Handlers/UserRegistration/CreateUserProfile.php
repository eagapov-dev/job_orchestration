<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Creates default user profile with settings.
 */
class CreateUserProfile extends BaseJobHandler
{
    protected ?string $queue = 'default';

    public function handle(JobExecution $execution, array $context): array
    {
        $userData = $context['CreateUserAccount'] ?? [];

        $this->logProgress($execution, 25, 'Creating profile record...');

        $this->logProgress($execution, 50, 'Setting default preferences...');

        // Simulate profile creation
        usleep(100000);

        $this->logProgress($execution, 75, 'Generating avatar...');

        $this->logProgress($execution, 100, 'Profile created');

        return [
            'profile_id' => 'PRF-' . substr($userData['user_id'] ?? 'unknown', 4),
            'avatar_url' => 'https://api.dicebear.com/7.x/initials/svg?seed=' . urlencode($userData['name'] ?? 'User'),
            'timezone' => 'UTC',
            'language' => 'en',
            'notifications_enabled' => true,
        ];
    }
}
