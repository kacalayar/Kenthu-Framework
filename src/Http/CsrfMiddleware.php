<?php

declare(strict_types=1);

namespace Kenthu\Http;

/**
 * Verifies CSRF tokens on state-changing web requests (skips GET/HEAD/OPTIONS and stateless /api or Bearer requests).
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Session $session)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if (str_starts_with($request->path, '/api') || str_starts_with($request->header('authorization', '') ?? '', 'Bearer ')) {
            return $next($request);
        }

        $expected = $this->session->token();
        $provided = (string) ($request->input('_token') ?? $request->header('x-csrf-token') ?? '');

        if ($provided === '' || !hash_equals($expected, $provided)) {
            return $request->wantsJson()
                ? Response::json(['error' => 'CSRF token mismatch'], 419)
                : Response::html('<h1>419 Page Expired</h1><p>CSRF token mismatch.</p>', 419);
        }

        return $next($request);
    }
}
