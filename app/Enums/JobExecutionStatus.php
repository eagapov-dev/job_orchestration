<?php

declare(strict_types=1);

namespace App\Enums;

enum JobExecutionStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Failed,
            self::Skipped,
            self::Cancelled,
        ]);
    }

    public function isSuccessful(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Skipped,
        ]);
    }

    public function canRetry(): bool
    {
        return $this === self::Failed;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Queued => 'Queued',
            self::Running => 'Running',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
            self::Skipped => 'Skipped',
            self::Cancelled => 'Cancelled',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => '⏳',
            self::Queued => '📋',
            self::Running => '⚡',
            self::Completed => '✅',
            self::Failed => '❌',
            self::Skipped => '⏭️',
            self::Cancelled => '🚫',
        };
    }
}
