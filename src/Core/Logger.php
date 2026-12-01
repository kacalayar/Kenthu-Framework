<?php

declare(strict_types=1);

namespace Kenthu\Core;

/**
 * Structured JSON logger for containers, microservices, and local files.
 */
final class Logger
{
    public function __construct(
        private readonly string $channel = 'stderr'
    ) {
    }

    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->log('INFO', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function warning(string $message, array $context = []): void
    {
        $this->log('WARNING', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void
    {
        $this->log('ERROR', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function log(string $level, string $message, array $context = []): void
    {
        $entry = json_encode([
            'timestamp' => gmdate('c'),
            'level' => strtoupper($level),
            'message' => $message,
            'context' => $context,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;

        $target = match ($this->channel) {
            'stdout' => 'php://stdout',
            'stderr' => 'php://stderr',
            default => $this->channel,
        };

        if ($target !== 'php://stdout' && $target !== 'php://stderr') {
            $dir = dirname($target);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }

        file_put_contents($target, $entry, FILE_APPEND | LOCK_EX);
    }
}
