<?php

declare(strict_types=1);

namespace App\Enums;

enum RetryStrategy: string
{
    case Fixed = 'fixed';
    case Linear = 'linear';
    case Exponential = 'exponential';

    /**
     * Calculate delay for the given attempt number.
     *
     * @param int $attempt Current attempt number (1-based)
     * @param int $baseDelay Base delay in seconds
     * @param int $maxDelay Maximum delay cap in seconds
     */
    public function calculateDelay(int $attempt, int $baseDelay, int $maxDelay = 3600): int
    {
        $delay = match ($this) {
            self::Fixed => $baseDelay,
            self::Linear => $baseDelay * $attempt,
            self::Exponential => $baseDelay * (2 ** ($attempt - 1)),
        };

        // Add jitter (±10%) to prevent thundering herd
        $jitter = (int) ($delay * 0.1 * (mt_rand(-100, 100) / 100));
        $delay += $jitter;

        return min($delay, $maxDelay);
    }

    public function description(): string
    {
        return match ($this) {
            self::Fixed => 'Same delay between each retry',
            self::Linear => 'Delay increases linearly (base × attempt)',
            self::Exponential => 'Delay doubles with each retry (base × 2^attempt)',
        };
    }
}
