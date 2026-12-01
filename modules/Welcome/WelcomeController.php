<?php

declare(strict_types=1);

namespace Modules\Welcome;

use Kenthu\Core\Config;
use Kenthu\Database\Connection;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\View\View;

final class WelcomeController
{
    public function __construct(
        private readonly Config $config,
        private readonly Connection $db
    ) {
    }

    public function home(Request $request): Response
    {
        $html = View::render(__DIR__ . '/views/home.php', [
            'appName' => (string) $this->config->get('app.name', 'Kenthu Framework'),
            'phpVersion' => PHP_VERSION,
            'env' => (string) $this->config->get('app.env', 'local'),
        ]);

        return Response::html($html);
    }

    public function health(Request $request): Response
    {
        return Response::json([
            'status' => 'ok',
            'service' => $this->config->get('app.name', 'Kenthu Framework'),
            'timestamp' => gmdate('c'),
        ]);
    }

    public function ready(Request $request): Response
    {
        $dbOk = $this->db->ping();
        return Response::json([
            'status' => $dbOk ? 'ready' : 'degraded',
            'checks' => ['database' => $dbOk ? 'up' : 'down'],
        ], $dbOk ? 200 : 503);
    }
}
