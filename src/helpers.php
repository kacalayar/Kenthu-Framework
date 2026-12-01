<?php

declare(strict_types=1);

use Kenthu\Core\Config;
use Kenthu\Http\Session;
use Kenthu\View\View;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Config::env($key, $default);
    }
}

if (!function_exists('e')) {
    /** Escape HTML output to prevent XSS. */
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('vite')) {
    /** Render Vite dev or production asset tags from public/build/manifest.json. */
    function vite(string ...$entries): string
    {
        return View::viteTags($entries);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return (new Session())->token();
    }
}
