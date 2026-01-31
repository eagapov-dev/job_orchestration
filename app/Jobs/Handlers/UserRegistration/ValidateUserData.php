<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

/**
 * Validates user registration data.
 */
class ValidateUserData extends BaseJobHandler
{
    protected ?string $queue = 'default';

    public function handle(JobExecution $execution, array $context): array
    {
        $email = $context['email'] ?? null;
        $name = $context['name'] ?? null;

        $this->logProgress($execution, 25, 'Validating email format...');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address');
        }

        $this->logProgress($execution, 50, 'Checking for existing user...');

        // Simulate check
        usleep(100000);

        $this->logProgress($execution, 75, 'Validating name...');

        if (!$name || strlen($name) < 2) {
            throw new \InvalidArgumentException('Name must be at least 2 characters');
        }

        $this->logProgress($execution, 100, 'Validation complete');

        return [
            'email' => strtolower(trim($email)),
            'name' => trim($name),
            'validated_at' => now()->toIso8601String(),
            'is_valid' => true,
        ];
    }
}
