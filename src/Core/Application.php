<?php

declare(strict_types=1);

namespace Kenthu\Core;

use Kenthu\Console\Scheduler;
use Kenthu\Database\Connection;
use Kenthu\Database\Model;
use Kenthu\Facades\Facade;
use Kenthu\Mail\Mailer;
use Kenthu\Queue\Queue;
use Kenthu\Security\Gate;
use Kenthu\Storage\Storage;
use Kenthu\Http\CorsMiddleware;
use Kenthu\Http\CsrfMiddleware;
use Kenthu\Http\DebugBarMiddleware;
use Kenthu\Http\MiddlewareInterface;
use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\Http\Router;
use Kenthu\Http\SecurityHeadersMiddleware;
use Kenthu\Http\Session;
use Kenthu\View\View;
use Throwable;

/**
 * Kenthu Application Kernel: boots config, container, modules, and handles requests.
 */
final class Application
{
    public readonly Container $container;
    public readonly Config $config;
    public readonly Router $router;

    /** @var list<class-string<MiddlewareInterface>> */
    private array $globalMiddleware = [
        CorsMiddleware::class,
        SecurityHeadersMiddleware::class,
        CsrfMiddleware::class,
        DebugBarMiddleware::class,
    ];

    public function __construct(public readonly string $basePath)
    {
        $this->config = new Config($basePath);
        $this->container = new Container();
        $this->router = new Router($this->container);

        Facade::setContainer($this->container);
        View::setBasePath($basePath);

        $this->container->singleton(self::class, $this);
        $this->container->singleton(Config::class, $this->config);
        $this->container->singleton(Router::class, $this->router);
        $this->container->singleton(Logger::class, fn () => new Logger((string) $this->config->get('app.log_channel', 'stderr')));
        $this->container->singleton(Session::class, fn () => new Session());
        $this->container->singleton(CsrfMiddleware::class, fn () => new CsrfMiddleware($this->container->make(Session::class)));
        $this->container->singleton(Connection::class, fn () => new Connection($this->config->get('app.database', [])));
        $this->container->singleton(EventDispatcher::class, fn () => new EventDispatcher());
        $this->container->singleton(Cache::class, fn () => new Cache($this->basePath . '/storage/cache'));
        $this->container->singleton(DatabaseCache::class, fn () => new DatabaseCache($this->container->make(Connection::class)));
        $this->container->singleton(RedisCache::class, function (): RedisCache {
            $cfg = $this->config->get('app.redis', []);
            return new RedisCache(
                host: (string) ($cfg['host'] ?? '127.0.0.1'),
                port: (int) ($cfg['port'] ?? 6379),
                password: (string) ($cfg['password'] ?? ''),
                database: (int) ($cfg['database'] ?? 0),
                tls: (bool) ($cfg['tls'] ?? false),
                clusterNodes: is_array($cfg['cluster_nodes'] ?? null) ? $cfg['cluster_nodes'] : [],
            );
        });
        $this->container->singleton(CacheInterface::class, fn (): CacheInterface => match ($this->config->get('app.cache_driver', 'file')) {
            'database' => $this->container->make(DatabaseCache::class),
            'redis' => $this->container->make(RedisCache::class),
            default => $this->container->make(Cache::class),
        });
        $this->container->singleton(Queue::class, fn () => new Queue($this->container->make(Connection::class), $this->container));
        $this->container->singleton(Storage::class, fn () => new Storage($this->basePath . '/storage/app'));
        $this->container->singleton(Mailer::class, fn () => new Mailer(logger: $this->container->make(Logger::class)));
        $this->container->singleton(Scheduler::class, fn () => new Scheduler());
        $this->container->singleton(Gate::class, fn () => new Gate());
        $this->container->singleton(Translator::class, fn () => new Translator($this->basePath . '/lang', (string) $this->config->get('app.locale', 'en')));
        Model::setConnectionResolver(fn (): Connection => $this->container->make(Connection::class));
        $this->container->singleton(CorsMiddleware::class, fn () => new CorsMiddleware($this->config->get('app.cors', [])));

        $this->bootModules();
    }

    public function handle(Request $request): Response
    {
        $this->container->singleton(Request::class, $request);

        try {
            $pipeline = array_reduce(
                array_reverse($this->globalMiddleware),
                fn (callable $next, string $mwClass) => fn (Request $req): Response => $this->container->make($mwClass)->handle($req, $next),
                fn (Request $req): Response => $this->router->dispatch($req)
            );

            return $pipeline($request);
        } catch (Throwable $e) {
            $handler = new ExceptionHandler(
                debug: (bool) $this->config->get('app.debug', false),
                logger: $this->container->make(Logger::class)
            );
            return $handler->handle($e, $request);
        }
    }

    private function bootModules(): void
    {
        $modules = $this->config->get('app.modules', []);
        if (!is_array($modules)) {
            return;
        }

        foreach ($modules as $moduleClass) {
            if (is_string($moduleClass) && class_exists($moduleClass)) {
                $module = $this->container->make($moduleClass);
                if (method_exists($module, 'register')) {
                    $module->register($this);
                }
            }
        }
    }
}
