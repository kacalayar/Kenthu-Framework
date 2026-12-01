<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Core\Container;
use RuntimeException;

/**
 * Lightweight Facade base class forwarding static calls to container-resolved instances.
 */
abstract class Facade
{
    private static ?Container $container = null;

    public static function setContainer(Container $container): void
    {
        self::$container = $container;
    }

    abstract protected static function accessor(): string;

    /** @param list<mixed> $args */
    public static function __callStatic(string $method, array $args): mixed
    {
        if (self::$container === null) {
            throw new RuntimeException('Facade container is not initialized.');
        }

        $instance = self::$container->make(static::accessor());
        return $instance->$method(...$args);
    }
}
