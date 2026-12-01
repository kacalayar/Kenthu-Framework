<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Http\Request;
use Kenthu\Http\Response;
use PHPUnit\Framework\TestCase;

final class RequestResponseTest extends TestCase
{
    public function testRequestInputAndWantsJson(): void
    {
        $req = new Request('POST', '/api/items', ['page' => '2'], ['name' => 'Kenthu'], ['accept' => 'application/json']);

        $this->assertSame('Kenthu', $req->input('name'));
        $this->assertSame('2', $req->input('page'));
        $this->assertTrue($req->wantsJson());
    }

    public function testResponseJsonAndHtml(): void
    {
        $json = Response::json(['ok' => true], 201);
        $this->assertSame(201, $json->status);
        $this->assertSame('{"ok":true}', $json->body);
        $this->assertSame('application/json; charset=UTF-8', $json->headers()['Content-Type']);

        $html = Response::html('<h1>Hi</h1>');
        $this->assertSame('text/html; charset=UTF-8', $html->headers()['Content-Type']);
    }
}
