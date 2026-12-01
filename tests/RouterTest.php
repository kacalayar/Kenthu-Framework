<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Container;
use Kenthu\Http\MiddlewareInterface;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\Http\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RouterTest extends TestCase
{
    public function testRouteParamsAndGroupMiddleware(): void
    {
        $router = new Router(new Container());
        $router->group(['prefix' => '/api', 'middleware' => [AppendHeaderMiddleware::class]], function (Router $r): void {
            $r->get('/users/{id}', fn (Request $req) => Response::json(['id' => $req->param('id')]));
        });

        $res = $router->dispatch(new Request('GET', '/api/users/42'));

        $this->assertSame(200, $res->status);
        $this->assertSame('{"id":"42"}', $res->body);
        $this->assertSame('1', $res->headers()['X-Test-Mw'] ?? null);
    }

    public function testThrows404OnMissingRoute(): void
    {
        $router = new Router(new Container());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(404);
        $router->dispatch(new Request('GET', '/missing'));
    }
}

final class AppendHeaderMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        return $next($request)->withHeader('X-Test-Mw', '1');
    }
}
