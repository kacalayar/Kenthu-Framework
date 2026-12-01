<?php

declare(strict_types=1);

namespace Kenthu\Core;

/**
 * Loads .env variables and PHP config files without external dependencies.
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $items = [];

    public function __construct(string $basePath)
    {
        $envFile = $basePath . '/.env';
        if (is_file($envFile)) {
            $this->loadEnv($envFile);
        }

        $configDir = $basePath . '/config';
        if (is_dir($configDir)) {
            foreach (glob($configDir . '/*.php') ?: [] as $file) {
                $key = basename($file, '.php');
                $loaded = require $file;
                if (is_array($loaded)) {
                    $this->items[$key] = $loaded;
                }
            }
        }
    }

    public static function env(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return ($val === false || $val === null) ? $default : $val;
    }

    public function get(string $path, mixed $default = null): mixed
    {
        $segments = explode('.', $path);
        $current = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    private function loadEnv(string $file): void
    {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $trimmed, 2);
            $name = trim($name);
            $value = trim($value, " \t\n\r\0\x0B\"'");

            if (!array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
                putenv("{$name}={$value}");
            }
        }
    }
}
