<?php

declare(strict_types=1);

namespace Kenthu\Auth;

use Kenthu\Core\Config;
use Kenthu\Http\MiddlewareInterface;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Throwable;

/**
 * Stateless Bearer JWT authentication middleware.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $authHeader = $request->header('authorization', '') ?? '';
        if (!str_starts_with($authHeader, 'Bearer ')) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }

        $token = trim(substr($authHeader, 7));
        $secret = (string) $this->config->get('app.key', '');

        try {
            $claims = Jwt::decode($token, $secret);
            return $next($request->withRouteParams(['auth_sub' => (string) ($claims['sub'] ?? '')]));
        } catch (Throwable) {
            return Response::json(['error' => 'Invalid or expired token'], 401);
        }
    }
}
