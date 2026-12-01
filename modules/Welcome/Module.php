<?php

declare(strict_types=1);

namespace Modules\Welcome;

use Kenthu\Core\Application;

final class Module
{
    public function register(Application $app): void
    {
        $router = $app->router;
        require __DIR__ . '/routes.php';
    }
}
