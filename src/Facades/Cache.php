<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Core\CacheInterface;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static void put(string $key, mixed $value, ?int $ttlSeconds = 3600)
 * @method static mixed remember(string $key, int $ttlSeconds, callable $callback)
 * @method static void forget(string $key)
 */
final class Cache extends Facade
{
    protected static function accessor(): string
    {
        return CacheInterface::class;
    }
}
