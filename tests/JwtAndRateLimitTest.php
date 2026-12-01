<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Auth\Jwt;
use Kenthu\Core\Cache;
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
        $this->assertSame(429, $mw->handle($req, $next)->status);

        foreach (glob($dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }
}
