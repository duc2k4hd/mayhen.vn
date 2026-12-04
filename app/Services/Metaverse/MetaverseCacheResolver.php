<?php

namespace App\Services\Metaverse;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Predis\Client;

/**
 * Bộ giải quyết Cache/Lock tương thích kép:
 * - Tự động dùng Redis (SET NX nguyên tử) nếu hosting/VPS đã cấu hình Redis.
 * - Tự động fallback về driver mặc định (database cache_locks / file) trên Shared Hosting/cPanel.
 */
class MetaverseCacheResolver
{
    public function storeName(): string
    {
        $configured = config('metaverse.cache_store');
        if (is_string($configured) && trim($configured) !== '') {
            if ($configured === 'redis' && ! $this->canUseRedis()) {
                return $this->fallbackStoreName();
            }

            return $configured;
        }

        $default = (string) config('cache.default', 'database');
        if ($default === 'redis' && ! $this->canUseRedis()) {
            return $this->fallbackStoreName();
        }

        return $default;
    }

    public function store(): Repository
    {
        return Cache::store($this->storeName());
    }

    public function lock(string $key, int $seconds = 5): Lock
    {
        return $this->store()->lock($key, $seconds);
    }

    public function isRedisActive(): bool
    {
        return $this->storeName() === 'redis';
    }

    protected function canUseRedis(): bool
    {
        return extension_loaded('redis') || class_exists(Client::class);
    }

    protected function fallbackStoreName(): string
    {
        return config('cache.stores.database') ? 'database' : 'file';
    }
}
