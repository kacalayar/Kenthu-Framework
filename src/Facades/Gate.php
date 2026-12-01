<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Security\Gate as GateService;

/**
 * @method static void define(string $ability, callable $callback)
 * @method static bool allows(string $ability, mixed $user, mixed ...$args)
 * @method static bool denies(string $ability, mixed $user, mixed ...$args)
 * @method static void authorize(string $ability, mixed $user, mixed ...$args)
 */
final class Gate extends Facade
{
    protected static function accessor(): string
    {
        return GateService::class;
    }
}
