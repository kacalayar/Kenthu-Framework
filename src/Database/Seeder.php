<?php

declare(strict_types=1);

namespace Kenthu\Database;

/**
 * Runs database seeders from database/seeders/*.php.
 */
final class Seeder
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $seedersPath
    ) {
    }

    /** @return list<string> */
    public function run(?string $only = null): array
    {
        if (!is_dir($this->seedersPath)) {
            return [];
        }

        $files = glob($this->seedersPath . '/*.php') ?: [];
        sort($files);
        $ran = [];

        foreach ($files as $file) {
            $name = basename($file, '.php');
            if ($only !== null && $only !== '' && $name !== $only) {
                continue;
            }

            $fn = require $file;
            if (is_callable($fn)) {
                $fn($this->connection);
                $ran[] = $name;
            }
        }

        return $ran;
    }
}
