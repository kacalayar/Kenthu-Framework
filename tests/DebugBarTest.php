<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Config;
use Kenthu\Database\Connection;
use Kenthu\Http\DebugBarMiddleware;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use PHPUnit\Framework\TestCase;

final class DebugBarTest extends TestCase
{
    public function testInjectsDebugBarInDevHtmlResponse(): void
    {
        $dir = $this->makeConfigDir(['debug' => true, 'env' => 'local']);
        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $mw = new DebugBarMiddleware(new Config($dir), $db);

        $res = $mw->handle(new Request('GET', '/'), function () use ($db): Response {
            $db->pdo()->exec('CREATE TABLE t (id INT)');
            $db->table('t')->get();
            return Response::html('<html><body><script>var x="</body>";</script><h1>Hi</h1></body></html>');
        });

        $this->assertSame(1, substr_count($res->body, 'id="kenthu-debugbar"'));
        $this->assertStringContainsString('<script>var x="</body>";</script>', $res->body);
        $this->assertStringContainsString('SQL: <b>1</b>', $res->body);
        $this->cleanupDir($dir);
    }

    public function testDisablesDebugBarInProductionOrJson(): void
    {
        $prodDir = $this->makeConfigDir(['debug' => true, 'env' => 'production']);
        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $prodMw = new DebugBarMiddleware(new Config($prodDir), $db);

        $htmlRes = $prodMw->handle(new Request('GET', '/'), fn () => Response::html('<html><body>Hi</body></html>'));
        $this->assertStringNotContainsString('kenthu-debugbar', $htmlRes->body);

        $devDir = $this->makeConfigDir(['debug' => true, 'env' => 'local']);
        $devMw = new DebugBarMiddleware(new Config($devDir), $db);
        $jsonRes = $devMw->handle(new Request('GET', '/api'), fn () => Response::json(['ok' => true]));
        $this->assertStringNotContainsString('kenthu-debugbar', $jsonRes->body);

        $this->cleanupDir($prodDir);
        $this->cleanupDir($devDir);
    }

    /** @param array<string, mixed> $appConfig */
    private function makeConfigDir(array $appConfig): string
    {
        $dir = sys_get_temp_dir() . '/kenthu_dbg_' . uniqid();
        mkdir($dir . '/config', 0775, true);
        file_put_contents($dir . '/config/app.php', '<?php return ' . var_export($appConfig, true) . ';');
        return $dir;
    }

    private function cleanupDir(string $dir): void
    {
        @unlink($dir . '/config/app.php');
        @rmdir($dir . '/config');
        @rmdir($dir);
    }
}
