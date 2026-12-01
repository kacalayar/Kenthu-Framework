<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Container;
use Kenthu\Database\Connection;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\Http\Router;
use PHPUnit\Framework\TestCase;

final class ResourceRouterAndPaginationTest extends TestCase
{
    public function testResourceRoutesRegisterAllFiveActions(): void
    {
        $router = new Router(new Container());
        $router->resource('/items', DummyResourceController::class);

        $this->assertSame('index', $router->dispatch(new Request('GET', '/items'))->body);
        $this->assertSame('store', $router->dispatch(new Request('POST', '/items'))->body);
        $this->assertSame('show:9', $router->dispatch(new Request('GET', '/items/9'))->body);
        $this->assertSame('update:9', $router->dispatch(new Request('PUT', '/items/9'))->body);
        $this->assertSame('destroy:9', $router->dispatch(new Request('DELETE', '/items/9'))->body);
    }

    public function testQueryBuilderPagination(): void
    {
        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db->pdo()->exec('CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT)');
        foreach (range(1, 5) as $i) {
            $db->table('notes')->insert(['title' => "Note {$i}"]);
        }

        $page2 = $db->table('notes')->orderBy('id', 'ASC')->paginate(perPage: 2, page: 2);

        $this->assertCount(2, $page2['data']);
        $this->assertSame('Note 3', $page2['data'][0]['title']);
        $this->assertSame(['total' => 5, 'per_page' => 2, 'current_page' => 2, 'last_page' => 3], $page2['meta']);
    }
}

final class DummyResourceController
{
    public function index(Request $r): Response { return Response::text('index'); }
    public function store(Request $r): Response { return Response::text('store'); }
    public function show(Request $r): Response { return Response::text('show:' . $r->param('id')); }
    public function update(Request $r): Response { return Response::text('update:' . $r->param('id')); }
    public function destroy(Request $r): Response { return Response::text('destroy:' . $r->param('id')); }
}
