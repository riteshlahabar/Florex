<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * What monitoring remembers between requests. In files, because the default
 * cache is the database, which may be the thing that broke.
 */
class MonitoringStore
{
    public function __construct(
        private readonly CacheFactory $cache,
        private readonly Config $config,
    ) {}

    public function get(string $key): mixed
    {
        return $this->store()->get('monitoring.'.$key);
    }

    public function put(string $key, mixed $value, int $seconds): void
    {
        $this->store()->put('monitoring.'.$key, $value, $seconds);
    }

    /**
     * True for the first caller only, until the seconds are over.
     */
    public function add(string $key, mixed $value, int $seconds): bool
    {
        return $this->store()->add('monitoring.'.$key, $value, $seconds);
    }

    public function forget(string $key): void
    {
        $this->store()->forget('monitoring.'.$key);
    }

    private function store(): Repository
    {
        return $this->cache->store((string) $this->config->get('monitoring.cache_store'));
    }
}
