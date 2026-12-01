<?php

declare(strict_types=1);

use Modules\Welcome\WelcomeController;

/** @var \Kenthu\Http\Router $router */
$router->get('/', [WelcomeController::class, 'home']);
$router->get('/health', [WelcomeController::class, 'health']);
$router->get('/ready', [WelcomeController::class, 'ready']);
