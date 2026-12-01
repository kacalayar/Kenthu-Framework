<?php

declare(strict_types=1);

namespace Kenthu\Core;

/**
 * Lightweight event bus for decoupled module-to-module communication.
 */
final class EventDispatcher
{
    /** @var array<string, list<callable>> */
    private array $listeners = [];

    public function listen(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function dispatch(string|object $event, mixed $payload = null): void
    {
        $name = is_object($event) ? $event::class : $event;
        $arg = is_object($event) ? $event : $payload;

        foreach ($this->listeners[$name] ?? [] as $listener) {
            $listener($arg);
        }
    }
}
