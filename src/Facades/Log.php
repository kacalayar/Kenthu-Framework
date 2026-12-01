<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Core\Logger;

/**
 * @method static void info(string $message, array $context = [])
 * @method static void warning(string $message, array $context = [])
 * @method static void error(string $message, array $context = [])
 */
final class Log extends Facade
{
    protected static function accessor(): string
    {
        return Logger::class;
    }
}
