<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\Container;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ContainerTest extends TestCase
{
    public function testAutoWiringAndSingleton(): void
    {
        $container = new Container();
        $container->singleton(DummyDep::class, DummyDep::class);

        $a = $container->make(DummyService::class);
        $b = $container->make(DummyService::class);

        $this->assertInstanceOf(DummyService::class, $a);
        $this->assertSame($a->dep, $b->dep);
    }

    public function testDetectsCircularDependency(): void
    {
        $container = new Container();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Circular dependency');
        $container->make(CircularA::class);
    }
}

final class DummyDep {}
final class DummyService { public function __construct(public readonly DummyDep $dep) {} }
final class CircularA { public function __construct(CircularB $b) {} }
final class CircularB { public function __construct(CircularA $a) {} }
