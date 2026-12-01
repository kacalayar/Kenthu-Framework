<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Http\CorsMiddleware;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use PHPUnit\Framework\TestCase;

final class CorsMiddlewareTest extends TestCase
{
    public function testHandlesPreflightOptionsRequest(): void
    {
        $mw = new CorsMiddleware(['allowed_origins' => 'https://app.example.com']);
        $res = $mw->handle(new Request('OPTIONS', '/api/test'), fn () => Response::text('should-not-run'));

        $this->assertSame(204, $res->status);
        $this->assertSame('https://app.example.com', $res->headers()['Access-Control-Allow-Origin']);
    }
}
