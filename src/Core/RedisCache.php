<?php

declare(strict_types=1);

namespace Kenthu\Core;

use RuntimeException;

/**
 * Zero-dependency Redis cache driver over RESP2 TCP/TLS sockets with Cluster MOVED/ASK support.
 */
final class RedisCache implements CacheInterface
{
    /** @var array<string, resource> */
    private array $sockets = [];

    /**
     * @param list<string> $clusterNodes Optional list of "host:port" seed nodes for Redis Cluster
     */
    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 6379,
        private readonly string $password = '',
        private readonly int $database = 0,
        private readonly float $timeout = 2.0,
        private readonly bool $tls = false,
        private readonly array $clusterNodes = [],
    ) {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $raw = $this->command('GET', $key);
        if (!is_string($raw)) {
            return $default;
        }

        $decoded = json_decode($raw, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }

    public function put(string $key, mixed $value, ?int $ttlSeconds = 3600): void
    {
        $encoded = json_encode($value, JSON_THROW_ON_ERROR);
        if ($ttlSeconds !== null && $ttlSeconds > 0) {
            $this->command('SETEX', $key, (string) $ttlSeconds, $encoded);
        } else {
            $this->command('SET', $key, $encoded);
        }
    }

    public function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $sentinel = new \stdClass();
        $cached = $this->get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }

        $value = $callback();
        $this->put($key, $value, $ttlSeconds);
        return $value;
    }

    public function forget(string $key): void
    {
        $this->command('DEL', $key);
    }

    public function increment(string $key, int $ttlSeconds = 60): int
    {
        $lua = "local c = redis.call('INCR', KEYS[1])\n"
            . "if c == 1 and tonumber(ARGV[1]) > 0 then redis.call('EXPIRE', KEYS[1], tonumber(ARGV[1])) end\n"
            . 'return c';

        return (int) $this->command('EVAL', $lua, '1', $key, (string) $ttlSeconds);
    }

    /** Encode arguments as a RESP2 array frame. */
    public static function encodeCommand(string ...$args): string
    {
        $out = '*' . count($args) . "\r\n";
        foreach ($args as $arg) {
            $out .= '$' . strlen($arg) . "\r\n{$arg}\r\n";
        }
        return $out;
    }

    /**
     * Parse a single RESP2 reply from a stream resource.
     *
     * @param resource $stream
     */
    public static function readReply($stream): mixed
    {
        $line = fgets($stream);
        if ($line === false) {
            throw new RuntimeException('Unexpected EOF reading from Redis.');
        }

        $type = $line[0];
        $payload = substr($line, 1, -2);

        return match ($type) {
            '+' => $payload,
            '-' => throw new RuntimeException("Redis error: {$payload}"),
            ':' => (int) $payload,
            '$' => self::readBulkString($stream, (int) $payload),
            '*' => self::readArray($stream, (int) $payload),
            default => throw new RuntimeException("Unknown RESP2 reply type [{$type}]."),
        };
    }

    /**
     * Parse Redis Cluster MOVED/ASK redirect error messages.
     *
     * @return array{type: 'MOVED'|'ASK', address: string}|null
     */
    public static function parseRedirect(string $errorMessage): ?array
    {
        $msg = str_starts_with($errorMessage, 'Redis error: ')
            ? substr($errorMessage, 13)
            : $errorMessage;

        if (preg_match('/^(MOVED|ASK)\s+\d+\s+(\S+)$/', trim($msg), $m) !== 1) {
            return null;
        }

        return ['type' => $m[1], 'address' => $m[2]];
    }

    private function command(string ...$args): mixed
    {
        $seeds = $this->clusterNodes !== [] ? $this->clusterNodes : ["{$this->host}:{$this->port}"];
        $seedIndex = 0;
        $address = $seeds[0];

        for ($attempt = 0; $attempt <= 5; $attempt++) {
            try {
                $sock = $this->connectTo($address);
                fwrite($sock, self::encodeCommand(...$args));
                return self::readReply($sock);
            } catch (RuntimeException $e) {
                $redirect = self::parseRedirect($e->getMessage());
                if ($redirect !== null) {
                    $address = $redirect['address'];
                    if ($redirect['type'] === 'ASK') {
                        $sock = $this->connectTo($address);
                        fwrite($sock, self::encodeCommand('ASKING'));
                        self::readReply($sock);
                    }
                    continue;
                }

                // Failover to next seed node on connection/socket failure (not Redis command errors)
                if (!str_starts_with($e->getMessage(), 'Redis error:') && ($seedIndex + 1) < count($seeds)) {
                    unset($this->sockets[$address]);
                    $address = $seeds[++$seedIndex];
                    continue;
                }

                throw $e;
            }
        }

        throw new RuntimeException('Redis Cluster redirect limit exceeded.');
    }

    /** @return resource */
    private function connectTo(string $address)
    {
        if (isset($this->sockets[$address]) && is_resource($this->sockets[$address])) {
            return $this->sockets[$address];
        }

        $scheme = $this->tls ? 'tls://' : 'tcp://';
        $sock = @stream_socket_client("{$scheme}{$address}", $errno, $errstr, $this->timeout);
        if (!is_resource($sock)) {
            throw new RuntimeException("Redis connection failed ({$scheme}{$address}): {$errstr}", $errno);
        }

        stream_set_timeout($sock, (int) ceil($this->timeout));
        $this->sockets[$address] = $sock;

        if ($this->password !== '') {
            fwrite($sock, self::encodeCommand('AUTH', $this->password));
            self::readReply($sock);
        }
        if ($this->database > 0 && $this->clusterNodes === []) {
            fwrite($sock, self::encodeCommand('SELECT', (string) $this->database));
            self::readReply($sock);
        }

        return $sock;
    }

    /** @param resource $stream */
    private static function readBulkString($stream, int $length): ?string
    {
        if ($length < 0) {
            return null;
        }

        $data = '';
        $remaining = $length + 2; // include trailing \r\n
        while ($remaining > 0) {
            $chunk = fread($stream, $remaining);
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('Unexpected EOF reading Redis bulk string.');
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }

        return substr($data, 0, $length);
    }

    /**
     * @param resource $stream
     * @return list<mixed>|null
     */
    private static function readArray($stream, int $count): ?array
    {
        if ($count < 0) {
            return null;
        }

        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $items[] = self::readReply($stream);
        }
        return $items;
    }
}
