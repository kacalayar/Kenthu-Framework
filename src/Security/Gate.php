<?php

declare(strict_types=1);

namespace Kenthu\Security;

use RuntimeException;

/**
 * Lightweight authorization Gate for ability/policy checks.
 */
final class Gate
{
    /** @var array<string, callable> */
    private array $abilities = [];

    public function define(string $ability, callable $callback): void
    {
        $this->abilities[$ability] = $callback;
    }

    public function allows(string $ability, mixed $user, mixed ...$args): bool
    {
        if (!isset($this->abilities[$ability])) {
            return false;
        }
        return (bool) ($this->abilities[$ability])($user, ...$args);
    }

    public function denies(string $ability, mixed $user, mixed ...$args): bool
    {
        return !$this->allows($ability, $user, ...$args);
    }

    public function authorize(string $ability, mixed $user, mixed ...$args): void
    {
        if (!$this->allows($ability, $user, ...$args)) {
            throw new RuntimeException("This action is unauthorized [{$ability}].", 403);
        }
    }
}
