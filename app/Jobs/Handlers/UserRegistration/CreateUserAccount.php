<?php

declare(strict_types=1);

namespace App\Jobs\Handlers\UserRegistration;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;
use Illuminate\Support\Str;

/**
 * Creates the user account in the database.
 */
class CreateUserAccount extends BaseJobHandler
{
    protected ?string $queue = 'default';

    public function handle(JobExecution $execution, array $context): array
    {
        $validatedData = $context['ValidateUserData'] ?? [];

        $this->logProgress($execution, 30, 'Generating user ID...');

        $userId = 'USR-' . strtoupper(Str::random(8));

        $this->logProgress($execution, 60, 'Creating account record...');

        // Simulate DB insert
        usleep(150000);

        $this->logProgress($execution, 100, 'Account created');

        return [
            'user_id' => $userId,
            'email' => $validatedData['email'],
            'name' => $validatedData['name'],
            'status' => 'active',
            'created_at' => now()->toIso8601String(),
        ];
    }
}
