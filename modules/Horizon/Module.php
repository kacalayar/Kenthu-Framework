<?php

declare(strict_types=1);

namespace Modules\Horizon;

use Kenthu\Core\Application;
use Kenthu\Database\Connection;
use Kenthu\Http\Request;
use Kenthu\Http\Response;

/**
 * Optional Queue Monitoring Module (Horizon-style). Enable in config/app.php.
 */
final class Module
{
    public function register(Application $app): void
    {
        $app->router->get('/horizon', function (Request $req) use ($app): Response {
            $pdo = $app->container->make(Connection::class)->pdo();
            $pdo->exec('CREATE TABLE IF NOT EXISTS jobs (id INTEGER PRIMARY KEY AUTOINCREMENT, job_class VARCHAR(255) NOT NULL, payload TEXT NOT NULL, locked_at VARCHAR(64) NULL, created_at VARCHAR(64) NOT NULL)');

            $pending = (int) $pdo->query('SELECT COUNT(*) FROM jobs WHERE locked_at IS NULL')->fetchColumn();
            $processing = (int) $pdo->query('SELECT COUNT(*) FROM jobs WHERE locked_at IS NOT NULL')->fetchColumn();

            return Response::json([
                'module' => 'Horizon',
                'queue' => ['pending' => $pending, 'processing' => $processing],
            ]);
        });
    }
}
