<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Console\Scheduler;
use Kenthu\Core\Logger;
use Kenthu\Database\Connection;
use Kenthu\Database\Seeder;
use Kenthu\Mail\Mailer;
use Kenthu\Storage\Storage;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StorageMailSchedulerTest extends TestCase
{
    public function testStoragePutGetDeleteAndTraversalBlock(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_store_' . uniqid();
        $storage = new Storage($dir);

        $storage->put('docs/hello.txt', 'world');
        $this->assertTrue($storage->exists('docs/hello.txt'));
        $this->assertSame('world', $storage->get('docs/hello.txt'));
        $this->assertTrue($storage->delete('docs/hello.txt'));
        $this->assertFalse($storage->exists('docs/hello.txt'));

        @rmdir($dir . '/docs');
        @rmdir($dir);

        $this->expectException(RuntimeException::class);
        $storage->get('../.env');
    }

    public function testMailerLogDriverAndScheduler(): void
    {
        $logFile = sys_get_temp_dir() . '/kenthu_mail_' . uniqid() . '.log';
        $mailer = new Mailer('log', 'noreply@kenthu.test', new Logger($logFile));
        $this->assertTrue($mailer->send('dev@kenthu.test', 'Hi', 'Body'));

        $log = file_get_contents($logFile) ?: '';
        @unlink($logFile);
        $this->assertStringContainsString('mail.sent', $log);

        $scheduler = new Scheduler();
        $ran = false;
        $scheduler->call('heartbeat', '* * * * *', function () use (&$ran): void {
            $ran = true;
        });
        $scheduler->call('never-now', '59 23 31 12 *', function (): void {});

        $executed = $scheduler->runDue(strtotime('2026-01-01 10:00:00'));
        $this->assertTrue($ran);
        $this->assertSame(['heartbeat'], $executed);
    }

    public function testSeederAndTransaction(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_seed_' . uniqid();
        mkdir($dir, 0775, true);
        file_put_contents($dir . '/UsersSeeder.php', <<<'PHP'
<?php
return static function (\Kenthu\Database\Connection $db): void {
    $db->table('users')->insert(['name' => 'Seeded']);
};
PHP
        );

        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db->pdo()->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');

        $db->transaction(fn () => (new Seeder($db, $dir))->run());
        $this->assertSame('Seeded', $db->table('users')->first()['name'] ?? null);

        @unlink($dir . '/UsersSeeder.php');
        @rmdir($dir);
    }
}
