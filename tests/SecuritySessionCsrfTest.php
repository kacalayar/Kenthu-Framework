<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Http\CsrfMiddleware;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\Http\Session;
use Kenthu\Security\Hash;
use PHPUnit\Framework\TestCase;

final class SecuritySessionCsrfTest extends TestCase
{
    public function testHashMakeAndCheck(): void
    {
        $hashed = Hash::make('secret123');
        $this->assertTrue(Hash::check('secret123', $hashed));
        $this->assertFalse(Hash::check('wrong', $hashed));
    }

    public function testCsrfMiddlewareBlocksMissingTokenAndAllowsValidToken(): void
    {
        $session = new Session();
        $session->put('_csrf_token', 'fixed-test-token');
        $mw = new CsrfMiddleware($session);
        $next = fn () => Response::text('ok');

        // Missing token on web POST => 419
        $blocked = $mw->handle(new Request('POST', '/submit'), $next);
        $this->assertSame(419, $blocked->status);

        // Valid token => 200
        $allowed = $mw->handle(new Request('POST', '/submit', body: ['_token' => 'fixed-test-token']), $next);
        $this->assertSame(200, $allowed->status);

        // Stateless /api route skips CSRF
        $api = $mw->handle(new Request('POST', '/api/orders'), $next);
        $this->assertSame(200, $api->status);
    }
}
