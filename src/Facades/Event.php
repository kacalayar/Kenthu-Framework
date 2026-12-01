<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Core\EventDispatcher;

/**
 * @method static void listen(string $event, callable $listener)
 * @method static void dispatch(string|object $event, mixed $payload = null)
 */
final class Event extends Facade
{
    protected static function accessor(): string
    {
        return EventDispatcher::class;
    }
}
