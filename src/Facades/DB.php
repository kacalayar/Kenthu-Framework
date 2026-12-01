<?php

declare(strict_types=1);

namespace Kenthu\Facades;

use Kenthu\Database\Connection;

/**
 * @method static \Kenthu\Database\QueryBuilder table(string $table)
 * @method static \PDO pdo()
 * @method static bool ping()
 */
final class DB extends Facade
{
    protected static function accessor(): string
    {
        return Connection::class;
    }
}
