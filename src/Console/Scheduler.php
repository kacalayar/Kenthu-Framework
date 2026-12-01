<?php

declare(strict_types=1);

namespace Kenthu\Console;

/**
 * Lightweight cron-like task scheduler.
 */
final class Scheduler
{
    /** @var list<array{name: string, expression: string, callback: callable}> */
    private array $tasks = [];

    public function call(string $name, string $cronExpression, callable $callback): void
    {
        $this->tasks[] = [
            'name' => $name,
            'expression' => trim($cronExpression),
            'callback' => $callback,
        ];
    }

    /** @return list<string> Names of tasks executed */
    public function runDue(?int $timestamp = null): array
    {
        $now = $timestamp ?? time();
        $ran = [];

        foreach ($this->tasks as $task) {
            if ($this->isDue($task['expression'], $now)) {
                ($task['callback'])();
                $ran[] = $task['name'];
            }
        }

        return $ran;
    }

    public function isDue(string $expr, int $timestamp): bool
    {
        $parts = preg_split('/\s+/', trim($expr)) ?: [];
        if (count($parts) !== 5) {
            return false;
        }

        $values = [
            (int) date('i', $timestamp),
            (int) date('G', $timestamp),
            (int) date('j', $timestamp),
            (int) date('n', $timestamp),
            (int) date('w', $timestamp),
        ];

        foreach ($parts as $idx => $part) {
            if ($part === '*') {
                continue;
            }
            if (str_starts_with($part, '*/')) {
                $step = max(1, (int) substr($part, 2));
                if ($values[$idx] % $step !== 0) {
                    return false;
                }
                continue;
            }
            if ((int) $part !== $values[$idx]) {
                return false;
            }
        }

        return true;
    }
}
