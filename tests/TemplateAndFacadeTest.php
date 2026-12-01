<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Core\CacheInterface;
use Kenthu\Core\Container;
use Kenthu\Core\EventDispatcher;
use Kenthu\Database\Connection;
use Kenthu\Facades\Cache;
use Kenthu\Facades\DB;
use Kenthu\Facades\Event;
use Kenthu\Facades\Facade;
use Kenthu\View\TemplateEngine;
use Kenthu\View\View;
use PHPUnit\Framework\TestCase;

final class TemplateAndFacadeTest extends TestCase
{
    public function testTemplateEngineCompilesEchoControlAndLayout(): void
    {
        $dir = sys_get_temp_dir() . '/kenthu_tpl_' . uniqid();
        mkdir($dir . '/views', 0775, true);

        file_put_contents($dir . '/views/layout.kth.php', '<html><title>{{ $title }}</title><body>@yield(\'content\')</body></html>');
        file_put_contents($dir . '/views/page.kth.php', <<<'TPL'
@extends('layout.kth.php')
@section('content')
@if($show)
<ul>@foreach($items as $item)<li>{{ $item }}</li>@endforeach</ul>
@endif
{!! $raw !!}
@endsection
TPL
        );

        View::setBasePath($dir);
        TemplateEngine::clearSections();
        $html = View::render($dir . '/views/page.kth.php', [
            'title' => '<Kenthu>',
            'show' => true,
            'items' => ['<script>xss</script>', 'safe'],
            'raw' => '<b>ok</b>',
        ]);

        $this->assertStringContainsString('<title>&lt;Kenthu&gt;</title>', $html);
        $this->assertStringContainsString('<li>&lt;script&gt;xss&lt;/script&gt;</li><li>safe</li>', $html);
        $this->assertStringContainsString('<b>ok</b>', $html);

        // Nested @extends + nested @section + ')' inside string literal
        file_put_contents($dir . '/views/base.kth.php', '<base>@yield(\'outer\')</base>');
        file_put_contents($dir . '/views/mid.kth.php', '@extends(\'base.kth.php\')@section(\'outer\')<mid>@yield(\'inner\')</mid>@endsection');
        file_put_contents($dir . '/views/leaf.kth.php', '@extends(\'mid.kth.php\')@section(\'inner\')@if($paren === \')\')<span>nested-ok</span>@endif@endsection');

        $nested = View::render($dir . '/views/leaf.kth.php', ['paren' => ')']);
        $this->assertSame('<base><mid><span>nested-ok</span></mid></base>', trim($nested));

        foreach (glob($dir . '/storage/views/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir . '/storage/views');
        @rmdir($dir . '/storage');
        foreach (['layout.kth.php', 'page.kth.php', 'base.kth.php', 'mid.kth.php', 'leaf.kth.php'] as $vf) {
            @unlink($dir . '/views/' . $vf);
        }
        @rmdir($dir . '/views');
        @rmdir($dir);
    }

    public function testFacadesResolveFromContainer(): void
    {
        $container = new Container();
        $container->singleton(Connection::class, fn () => new Connection(['driver' => 'sqlite', 'database' => ':memory:']));
        $container->singleton(EventDispatcher::class, fn () => new EventDispatcher());
        $cacheDir = sys_get_temp_dir() . '/kenthu_fc_' . uniqid();
        $container->singleton(CacheInterface::class, fn () => new \Kenthu\Core\Cache($cacheDir));

        Facade::setContainer($container);

        DB::pdo()->exec('CREATE TABLE t (id INTEGER PRIMARY KEY, name TEXT)');
        DB::table('t')->insert(['name' => 'FacadeRow']);
        $row = DB::table('t')->first();
        $this->assertSame('FacadeRow', $row['name'] ?? null);

        Cache::put('hello', 'world', 60);
        $this->assertSame('world', Cache::get('hello'));

        $fired = false;
        Event::listen('ping', function () use (&$fired): void {
            $fired = true;
        });
        Event::dispatch('ping');
        $this->assertTrue($fired);

        foreach (glob($cacheDir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($cacheDir);
    }
}
