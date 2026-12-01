<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Application;
use Kenthu\Core\CacheInterface;
use Kenthu\Http\Request;
use Modules\Broadcast\Module as BroadcastModule;
use Modules\Horizon\Module as HorizonModule;
use Modules\Telescope\Module as TelescopeModule;
use PHPUnit\Framework\TestCase;

final class OptionalModulesTest extends TestCase
{
    public function testHorizonTelescopeAndBroadcastModules(): void
    {
        $app = new Application(dirname(__DIR__));
        (new HorizonModule())->register($app);
        (new TelescopeModule())->register($app);
        (new BroadcastModule())->register($app);

        $horizon = $app->handle(new Request('GET', '/horizon'));
        $this->assertSame(200, $horizon->status);
        $this->assertStringContainsString('"module":"Horizon"', $horizon->body);

        $telescope = $app->handle(new Request('GET', '/telescope'));
        $this->assertSame(200, $telescope->status);
        $this->assertStringContainsString('"module":"Telescope"', $telescope->body);

        BroadcastModule::publish($app->container->make(CacheInterface::class), 'chat', 'msg', ['text' => 'hi']);
        $sse = $app->handle(new Request('GET', '/broadcast/events', ['channel' => 'chat']));
        $this->assertSame(200, $sse->status);
        $this->assertStringContainsString('text/event-stream', $sse->headers()['Content-Type']);
        $this->assertStringContainsString('hi', $sse->body);
    }
}
