<?php

declare(strict_types=1);

namespace Kenthu\Http;

/**
 * Adds baseline security headers (anti-clickjacking, anti-MIME-sniffing, referrer policy).
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        return $next($request)
            ->withHeader('X-Frame-Options', 'SAMEORIGIN')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
