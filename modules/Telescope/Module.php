<?php

declare(strict_types=1);

namespace Modules\Telescope;

use Kenthu\Core\Application;
use Kenthu\Database\Connection;
use Kenthu\Http\Request;
use Kenthu\Http\Response;

/**
 * Optional Dev Inspector Module (Telescope-style). Enable in config/app.php for local dev.
 */
final class Module
{
    public function register(Application $app): void
    {
        $app->router->get('/telescope', function (Request $req) use ($app): Response {
            if ($app->config->get('app.env', 'local') === 'production') {
                return Response::json(['error' => 'Telescope is disabled in production'], 403);
            }

            $routes = array_map(
                fn (array $r) => ['method' => $r['method'], 'path' => $r['path']],
                $app->router->routes()
            );

            return Response::json([
                'module' => 'Telescope',
                'env' => $app->config->get('app.env'),
                'routes_count' => count($routes),
                'routes' => $routes,
                'queries' => $app->container->make(Connection::class)->getQueryLog(),
            ]);
        });
    }
}
