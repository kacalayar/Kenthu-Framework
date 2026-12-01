<?php

declare(strict_types=1);

namespace Kenthu\Http;

use Kenthu\Core\CacheInterface;

/**
 * Fixed-window rate limiter middleware backed by CacheInterface (file or multi-node database).
 */
final class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly int $maxAttempts = 60,
        private readonly int $windowSeconds = 60,
        private readonly bool $trustProxy = false
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        $clientIp = ($this->trustProxy ? $request->header('x-forwarded-for') : null)
            ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $key = 'ratelimit:' . $clientIp . ':' . $request->path;

        $count = $this->cache->increment($key, $this->windowSeconds);

        if ($count > $this->maxAttempts) {
            return Response::json(['error' => 'Too Many Requests'], 429)
                ->withHeader('X-RateLimit-Limit', (string) $this->maxAttempts)
                ->withHeader('X-RateLimit-Remaining', '0');
        }

        return $next($request)
            ->withHeader('X-RateLimit-Limit', (string) $this->maxAttempts)
            ->withHeader('X-RateLimit-Remaining', (string) max(0, $this->maxAttempts - $count));
    }
}
