<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Queue\Queue as QueueService;

/**
 * @method static void push(string $jobClass, array $payload = [])
 * @method static bool workNext()
 */
final class Queue extends Facade
{
    protected static function accessor(): string
    {
        return QueueService::class;
    }
}
