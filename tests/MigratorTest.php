<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Database\Connection;
use Kenthu\Database\Migrator;
use PHPUnit\Framework\TestCase;

final class MigratorTest extends TestCase
{
    public function testMigrateAndRollback(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_migs_' . uniqid();
        mkdir($dir, 0775, true);

        file_put_contents($dir . '/001_create_items.php', <<<'PHP'
<?php
return [
    'up' => static fn (PDO $pdo) => $pdo->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)'),
    'down' => static fn (PDO $pdo) => $pdo->exec('DROP TABLE IF EXISTS items'),
];
PHP
        );

        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $migrator = new Migrator($db, $dir);

        $ran = $migrator->migrate();
        $this->assertSame(['001_create_items'], $ran);
        $this->assertSame([], $migrator->migrate());

        $rolled = $migrator->rollback(1);
        $this->assertSame(['001_create_items'], $rolled);

        @unlink($dir . '/001_create_items.php');
        @rmdir($dir);
    }
}
