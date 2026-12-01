<?php

declare(strict_types=1);

namespace Kenthu\Core;

interface CacheInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function put(string $key, mixed $value, ?int $ttlSeconds = 3600): void;

    public function remember(string $key, int $ttlSeconds, callable $callback): mixed;

    public function forget(string $key): void;

    public function increment(string $key, int $ttlSeconds = 60): int;
}
