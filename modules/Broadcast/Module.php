<?php

declare(strict_types=1);

namespace Modules\Broadcast;

use Kenthu\Core\Application;
use Kenthu\Core\CacheInterface;
use Kenthu\Http\Request;
use Kenthu\Http\Response;

/**
 * Optional SSE Broadcasting Module (Echo-style). Enable in config/app.php.
 */
final class Module
{
    public function register(Application $app): void
    {
        $app->router->get('/broadcast/events', function (Request $req) use ($app): Response {
            $channel = (string) ($req->input('channel', 'public'));
            $cache = $app->container->make(CacheInterface::class);
            $latest = (int) $cache->get("broadcast:{$channel}:seq", 0);
            $events = [];

            for ($i = max(1, $latest - 19); $i <= $latest; $i++) {
                $item = $cache->get("broadcast:{$channel}:{$i}");
                if (is_array($item)) {
                    $events[] = $item;
                }
            }

            return new Response(
                "event: message\ndata: " . json_encode($events, JSON_THROW_ON_ERROR) . "\n\n",
                200,
                ['Content-Type' => 'text/event-stream', 'Cache-Control' => 'no-cache']
            );
        });
    }

    public static function publish(CacheInterface $cache, string $channel, string $event, mixed $data): void
    {
        $seq = $cache->increment("broadcast:{$channel}:seq", 300);
        $cache->put(
            "broadcast:{$channel}:{$seq}",
            ['event' => $event, 'data' => $data, 'at' => gmdate('c')],
            300
        );
    }
}
