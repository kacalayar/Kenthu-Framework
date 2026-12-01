<?php

declare(strict_types=1);

namespace Kenthu\Http;

/**
 * Handles CORS headers and preflight OPTIONS requests for APIs & microservices.
 */
final class CorsMiddleware implements MiddlewareInterface
{
    /** @param array<string, string> $config */
    public function __construct(private readonly array $config = [])
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $origins = $this->config['allowed_origins'] ?? '*';
        $methods = $this->config['allowed_methods'] ?? 'GET, POST, PUT, PATCH, DELETE, OPTIONS';
        $headers = $this->config['allowed_headers'] ?? 'Content-Type, Authorization, X-Requested-With';

        $response = $request->method === 'OPTIONS'
            ? new Response('', 204)
            : $next($request);

        return $response
            ->withHeader('Access-Control-Allow-Origin', $origins)
            ->withHeader('Access-Control-Allow-Methods', $methods)
            ->withHeader('Access-Control-Allow-Headers', $headers);
    }
}
