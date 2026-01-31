<?php

declare(strict_types=1);

namespace App\Services\Execution;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LockManager
{
    private string $owner;
    private string $driver;

    public function __construct()
    {
        $this->owner = Str::uuid()->toString();
        $this->driver = config('orchestrator.lock_driver', 'cache');
    }

    /**
     * Acquire a lock.
     *
     * @param string $key Lock key
     * @param int $ttl Time to live in seconds
     * @return bool True if lock acquired
     */
    public function acquire(string $key, int $ttl = 60): bool
    {
        return match ($this->driver) {
            'database' => $this->acquireDatabase($key, $ttl),
            'redis' => $this->acquireRedis($key, $ttl),
            default => $this->acquireCache($key, $ttl),
        };
    }

    /**
     * Release a lock.
     */
    public function release(string $key): bool
    {
        return match ($this->driver) {
            'database' => $this->releaseDatabase($key),
            'redis' => $this->releaseRedis($key),
            default => $this->releaseCache($key),
        };
    }

    /**
     * Extend lock TTL.
     */
    public function extend(string $key, int $ttl = 60): bool
    {
        return match ($this->driver) {
            'database' => $this->extendDatabase($key, $ttl),
            'redis' => $this->extendRedis($key, $ttl),
            default => $this->extendCache($key, $ttl),
        };
    }

    /**
     * Check if lock is held by current owner.
     */
    public function owns(string $key): bool
    {
        return match ($this->driver) {
            'database' => $this->ownsDatabase($key),
            'redis' => $this->ownsRedis($key),
            default => $this->ownsCache($key),
        };
    }

    // ─────────────────────────────────────────────────────────────
    // Cache Driver (default)
    // ─────────────────────────────────────────────────────────────

    private function acquireCache(string $key, int $ttl): bool
    {
        $lock = Cache::lock("workflow_lock:{$key}", $ttl);
        
        if ($lock->get()) {
            Cache::put("workflow_lock_owner:{$key}", $this->owner, $ttl);
            return true;
        }

        return false;
    }

    private function releaseCache(string $key): bool
    {
        if (!$this->ownsCache($key)) {
            return false;
        }

        Cache::forget("workflow_lock:{$key}");
        Cache::forget("workflow_lock_owner:{$key}");
        
        return true;
    }

    private function extendCache(string $key, int $ttl): bool
    {
        if (!$this->ownsCache($key)) {
            return false;
        }

        $lock = Cache::lock("workflow_lock:{$key}", $ttl);
        $lock->forceRelease();
        
        return $this->acquireCache($key, $ttl);
    }

    private function ownsCache(string $key): bool
    {
        return Cache::get("workflow_lock_owner:{$key}") === $this->owner;
    }

    // ─────────────────────────────────────────────────────────────
    // Database Driver
    // ─────────────────────────────────────────────────────────────

    private function acquireDatabase(string $key, int $ttl): bool
    {
        // Clean up expired locks first
        DB::table('workflow_locks')
            ->where('expires_at', '<', now())
            ->delete();

        try {
            DB::table('workflow_locks')->insert([
                'key' => $key,
                'owner' => $this->owner,
                'expires_at' => now()->addSeconds($ttl),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        } catch (\Illuminate\Database\QueryException $e) {
            // Lock already exists
            return false;
        }
    }

    private function releaseDatabase(string $key): bool
    {
        return DB::table('workflow_locks')
            ->where('key', $key)
            ->where('owner', $this->owner)
            ->delete() > 0;
    }

    private function extendDatabase(string $key, int $ttl): bool
    {
        return DB::table('workflow_locks')
            ->where('key', $key)
            ->where('owner', $this->owner)
            ->update([
                'expires_at' => now()->addSeconds($ttl),
                'updated_at' => now(),
            ]) > 0;
    }

    private function ownsDatabase(string $key): bool
    {
        return DB::table('workflow_locks')
            ->where('key', $key)
            ->where('owner', $this->owner)
            ->where('expires_at', '>', now())
            ->exists();
    }

    // ─────────────────────────────────────────────────────────────
    // Redis Driver (atomic operations)
    // ─────────────────────────────────────────────────────────────

    private function acquireRedis(string $key, int $ttl): bool
    {
        $redis = Cache::getStore()->getRedis();
        $lockKey = "workflow_lock:{$key}";

        // SET NX with EX (atomic)
        $result = $redis->set($lockKey, $this->owner, 'EX', $ttl, 'NX');

        // Predis returns Status object with "OK", PhpRedis returns true
        return $result !== null && $result !== false;
    }

    private function releaseRedis(string $key): bool
    {
        $redis = Cache::getStore()->getRedis();
        $lockKey = "workflow_lock:{$key}";

        // Lua script for atomic check-and-delete
        $script = <<<'LUA'
            if redis.call("get", KEYS[1]) == ARGV[1] then
                return redis.call("del", KEYS[1])
            else
                return 0
            end
        LUA;

        return $redis->eval($script, 1, $lockKey, $this->owner) === 1;
    }

    private function extendRedis(string $key, int $ttl): bool
    {
        $redis = Cache::getStore()->getRedis();
        $lockKey = "workflow_lock:{$key}";

        // Lua script for atomic check-and-extend
        $script = <<<'LUA'
            if redis.call("get", KEYS[1]) == ARGV[1] then
                return redis.call("expire", KEYS[1], ARGV[2])
            else
                return 0
            end
        LUA;

        return $redis->eval($script, 1, $lockKey, $this->owner, $ttl) === 1;
    }

    private function ownsRedis(string $key): bool
    {
        $redis = Cache::getStore()->getRedis();
        $lockKey = "workflow_lock:{$key}";

        return $redis->get($lockKey) === $this->owner;
    }

    // ─────────────────────────────────────────────────────────────
    // Utilities
    // ─────────────────────────────────────────────────────────────

    /**
     * Execute callback with lock.
     *
     * @param string $key Lock key
     * @param callable $callback Callback to execute
     * @param int $ttl Lock TTL
     * @param int $waitTimeout Max seconds to wait for lock
     * @return mixed Callback result or null if lock not acquired
     */
    public function withLock(
        string $key,
        callable $callback,
        int $ttl = 60,
        int $waitTimeout = 0
    ): mixed {
        $startTime = time();

        while (true) {
            if ($this->acquire($key, $ttl)) {
                try {
                    return $callback();
                } finally {
                    $this->release($key);
                }
            }

            if ($waitTimeout === 0 || (time() - $startTime) >= $waitTimeout) {
                return null;
            }

            // Wait 100ms before retry
            usleep(100000);
        }
    }

    /**
     * Get current owner ID.
     */
    public function getOwner(): string
    {
        return $this->owner;
    }
}
