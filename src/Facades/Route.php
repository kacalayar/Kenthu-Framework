<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Http\Router;

/**
 * @method static Router get(string $path, callable|array $handler)
 * @method static Router post(string $path, callable|array $handler)
 * @method static Router put(string $path, callable|array $handler)
 * @method static Router delete(string $path, callable|array $handler)
 * @method static void resource(string $path, string $controller)
 * @method static void group(array $attrs, callable $callback)
 */
final class Route extends Facade
{
    protected static function accessor(): string
    {
        return Router::class;
    }
}
