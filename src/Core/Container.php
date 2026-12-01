<?php

declare(strict_types=1);

namespace Kenthu\Core;

use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Lightweight auto-wiring Dependency Injection container.
 */
final class Container
{
    /** @var array<string, callable|string|object> */
    private array $bindings = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, bool> */
    private array $resolving = [];

    public function bind(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
    }

    public function singleton(string $abstract, callable|string|object $concrete): void
    {
        if (is_object($concrete) && !$concrete instanceof \Closure) {
            $this->instances[$abstract] = $concrete;
            return;
        }

        $this->bindings[$abstract] = fn (self $c) => $this->instances[$abstract] ??= is_callable($concrete)
            ? $concrete($c)
            : $c->build($concrete);
    }

    public function make(string $abstract): object
    {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        if (isset($this->bindings[$abstract])) {
            $concrete = $this->bindings[$abstract];
            return is_callable($concrete) ? $concrete($this) : $this->build($concrete);
        }

        return $this->build($abstract);
    }

    private function build(string $class): object
    {
        if (isset($this->resolving[$class])) {
            throw new RuntimeException("Circular dependency detected while resolving [{$class}].");
        }

        if (!class_exists($class)) {
            throw new RuntimeException("Class [{$class}] does not exist.");
        }

        $this->resolving[$class] = true;

        try {
            $reflector = new ReflectionClass($class);
            if (!$reflector->isInstantiable()) {
                throw new RuntimeException("Class [{$class}] is not instantiable.");
            }

            $constructor = $reflector->getConstructor();
            if ($constructor === null) {
                return new $class();
            }

            $deps = [];
            foreach ($constructor->getParameters() as $param) {
                $type = $param->getType();
                if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                    $deps[] = $this->make($type->getName());
                } elseif ($param->isDefaultValueAvailable()) {
                    $deps[] = $param->getDefaultValue();
                } else {
                    throw new RuntimeException("Cannot resolve parameter [\${$param->getName()}] in [{$class}].");
                }
            }

            return $reflector->newInstanceArgs($deps);
        } finally {
            unset($this->resolving[$class]);
        }
    }
}
