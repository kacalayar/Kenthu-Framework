<?php

declare(strict_types=1);

namespace Kenthu\Core;

/**
 * Simple file-backed key-value cache with TTL support.
 */
final class Cache implements CacheInterface
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return $default;
        }

        $raw = file_get_contents($path);
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data) || !array_key_exists('expires_at', $data)) {
            return $default;
        }

        if ($data['expires_at'] !== null && time() > (int) $data['expires_at']) {
            @unlink($path);
            return $default;
        }

        return $data['value'];
    }

    public function put(string $key, mixed $value, ?int $ttlSeconds = 3600): void
    {
        $payload = json_encode([
            'expires_at' => $ttlSeconds === null ? null : time() + $ttlSeconds,
            'value' => $value,
        ], JSON_THROW_ON_ERROR);

        file_put_contents($this->path($key), $payload, LOCK_EX);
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
        @unlink($this->path($key));
    }

    private function path(string $key): string
    {
        return rtrim($this->directory, '/\\') . '/' . hash('sha256', $key) . '.json';
    }
}
