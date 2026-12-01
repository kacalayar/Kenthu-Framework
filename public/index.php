<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Kenthu\Core\Application;
use Kenthu\Http\Request;

$app = new Application(dirname(__DIR__));
$response = $app->handle(Request::capture());
$response->send();
