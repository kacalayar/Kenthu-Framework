<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Cache;
use Kenthu\Core\Container;
use Kenthu\Core\DatabaseCache;
use Kenthu\Core\EventDispatcher;
use Kenthu\Core\RedisCache;
use Kenthu\Database\Connection;
use Kenthu\Queue\JobInterface;
use Kenthu\Queue\Queue;
use PHPUnit\Framework\TestCase;

final class EventCacheQueueTest extends TestCase
{
    public function testEventDispatcher(): void
    {
        $events = new EventDispatcher();
        $received = null;
        $events->listen('user.created', function (mixed $payload) use (&$received): void {
            $received = $payload;
        });

        $events->dispatch('user.created', ['id' => 7]);
        $this->assertSame(['id' => 7], $received);
    }

    public function testCachePutRememberAndForget(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_cache_' . uniqid();
        $cache = new Cache($dir);

        $calls = 0;
        $v1 = $cache->remember('k1', 60, function () use (&$calls): string {
            $calls++;
            return 'hello';
        });
        $v2 = $cache->remember('k1', 60, function () use (&$calls): string {
            $calls++;
            return 'world';
        });

        $this->assertSame('hello', $v1);
        $this->assertSame('hello', $v2);
        $this->assertSame(1, $calls);

        $cache->forget('k1');
        $this->assertNull($cache->get('k1'));
        foreach (glob($dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }

    public function testQueuePushAndWorkNext(): void
    {
        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $queue = new Queue($db, new Container());

        DummyJob::$handled = [];
        $queue->push(DummyJob::class, ['email' => 'a@b.com']);

        $this->assertTrue($queue->workNext());
        $this->assertSame([['email' => 'a@b.com']], DummyJob::$handled);
        $this->assertFalse($queue->workNext());
    }

    public function testMultiNodeDatabaseCacheAndLockedQueue(): void
    {
        $db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $cache = new DatabaseCache($db);
        $cache->put('rate:10.0.0.1', ['count' => 3], 60);
        $this->assertSame(['count' => 3], $cache->get('rate:10.0.0.1'));
        $this->assertSame(1, $cache->increment('atomic:key', 60));
        $this->assertSame(2, $cache->increment('atomic:key', 60));

        $queue = new Queue($db, new Container());
        $queue->push(DummyJob::class, ['email' => 'locked@test']);
        $db->pdo()->exec("UPDATE jobs SET locked_at = '2026-01-01T00:00:00+00:00'");

        // Locked job by another node must not be claimed
        $this->assertFalse($queue->workNext());
    }

    public function testRedisResp2EncodingAndReplyParsing(): void
    {
        $encoded = RedisCache::encodeCommand('SETEX', 'k1', '60', '{"ok":true}');
        $this->assertSame("*4\r\n\$5\r\nSETEX\r\n\$2\r\nk1\r\n\$2\r\n60\r\n\$11\r\n{\"ok\":true}\r\n", $encoded);

        $stream = fopen('php://memory', 'r+');
        assert($stream !== false);
        fwrite($stream, "+OK\r\n:42\r\n\$5\r\nhello\r\n\$-1\r\n");
        rewind($stream);

        $this->assertSame('OK', RedisCache::readReply($stream));
        $this->assertSame(42, RedisCache::readReply($stream));
        $this->assertSame('hello', RedisCache::readReply($stream));
        $this->assertNull(RedisCache::readReply($stream));
        fclose($stream);
    }

    public function testRedisClusterRedirectParsing(): void
    {
        $moved = RedisCache::parseRedirect('Redis error: MOVED 3999 10.0.0.2:6379');
        $this->assertSame(['type' => 'MOVED', 'address' => '10.0.0.2:6379'], $moved);

        $ask = RedisCache::parseRedirect('ASK 12182 10.0.0.3:6380');
        $this->assertSame(['type' => 'ASK', 'address' => '10.0.0.3:6380'], $ask);

        $this->assertNull(RedisCache::parseRedirect('Redis error: ERR syntax error'));
    }

    public function testRedisClusterFailsOverToNextSeedNode(): void
    {
        $redis = new RedisCache(
            timeout: 0.1,
            clusterNodes: ['127.0.0.1:59991', '127.0.0.1:59992']
        );

        try {
            $redis->get('missing');
            $this->fail('Expected RuntimeException when all seed nodes are unreachable.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('127.0.0.1:59992', $e->getMessage());
        }
    }
}

final class DummyJob implements JobInterface
{
    /** @var list<array<string, mixed>> */
    public static array $handled = [];

    public function handle(array $payload): void
    {
        self::$handled[] = $payload;
    }
}
