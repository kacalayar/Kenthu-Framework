<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Auth\AuthMiddleware;
use Kenthu\Auth\Jwt;
use Kenthu\Core\Cache;
use Kenthu\Core\Config;
use Kenthu\Http\RateLimitMiddleware;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class JwtAndRateLimitTest extends TestCase
{
    public function testJwtEncodeDecodeAndTamperRejection(): void
    {
        $token = Jwt::encode(['sub' => 'user-42', 'role' => 'admin'], 'super-secret', 60);
        $claims = Jwt::decode($token, 'super-secret');

        $this->assertSame('user-42', $claims['sub']);
        $this->assertSame('admin', $claims['role']);

        $this->expectException(RuntimeException::class);
        Jwt::decode($token . 'tampered', 'super-secret');
    }

    public function testRateLimitBlocksAfterMaxAttempts(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_rl_' . uniqid();
        $mw = new RateLimitMiddleware(new Cache($dir), maxAttempts: 2, windowSeconds: 60);
        $req = new Request('GET', '/api/ping', headers: ['x-forwarded-for' => '10.0.0.1']);
        $next = fn () => Response::text('pong');

        $this->assertSame(200, $mw->handle($req, $next)->status);
        $this->assertSame(200, $mw->handle($req, $next)->status);
        // Spoofed X-Forwarded-For must NOT bypass rate limit when trustProxy=false
        $spoofed = new Request('GET', '/api/ping', headers: ['x-forwarded-for' => '9.9.9.9']);
        $this->assertSame(429, $mw->handle($spoofed, $next)->status);

        foreach (glob($dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }

    public function testAuthMiddlewarePreservesRouteParams(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_auth_' . uniqid();
        mkdir($dir . '/config', 0775, true);
        file_put_contents($dir . '/config/app.php', "<?php return ['key' => 'test-secret'];");

        $mw = new AuthMiddleware(new Config($dir));
        $token = Jwt::encode(['sub' => 'u-9'], 'test-secret', 60);
        $req = (new Request('GET', '/api/orders/42', headers: ['authorization' => "Bearer {$token}"]))
            ->withRouteParams(['id' => '42']);

        $res = $mw->handle($req, fn (Request $r) => Response::text($r->param('id') . ':' . $r->param('auth_sub')));
        $this->assertSame('42:u-9', $res->body);

        @unlink($dir . '/config/app.php');
        @rmdir($dir . '/config');
        @rmdir($dir);
    }
}
