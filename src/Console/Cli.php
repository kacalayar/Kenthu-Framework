<?php

declare(strict_types=1);

namespace Kenthu\Console;

use Kenthu\Core\Application;
use Kenthu\Database\Connection;
use Kenthu\Database\Migrator;
use Kenthu\Database\Seeder;
use Kenthu\Queue\Queue;

/**
 * Minimal CLI runner: serve, route:list, make:module.
 */
final class Cli
{
    public function __construct(private readonly Application $app)
    {
    }

    /** @param list<string> $argv */
    public function run(array $argv): int
    {
        $command = $argv[1] ?? 'help';

        return match ($command) {
            'serve' => $this->serve($argv[2] ?? '127.0.0.1:8000'),
            'route:list' => $this->routeList(),
            'make:module' => $this->makeModule($argv[2] ?? ''),
            'migrate' => $this->migrate(),
            'migrate:rollback' => $this->migrateRollback((int) ($argv[2] ?? 1)),
            'make:migration' => $this->makeMigration($argv[2] ?? ''),
            'db:seed' => $this->dbSeed($argv[2] ?? null),
            'queue:work' => $this->queueWork(),
            'schedule:run' => $this->scheduleRun(),
            default => $this->help(),
        };
    }

    private function serve(string $host): int
    {
        $publicDir = $this->app->basePath . '/public';
        echo "Kenthu dev server running at http://{$host}\n";
        passthru(sprintf('php -S %s -t %s', escapeshellarg($host), escapeshellarg($publicDir)), $code);
        return (int) $code;
    }

    private function routeList(): int
    {
        $routes = $this->app->router->routes();
        if ($routes === []) {
            echo "No routes registered.\n";
            return 0;
        }

        printf("%-8s %-30s %s\n", 'METHOD', 'PATH', 'HANDLER');
        echo str_repeat('-', 65) . "\n";
        foreach ($routes as $r) {
            $handler = is_array($r['handler']) ? $r['handler'][0] . '@' . $r['handler'][1] : 'Closure';
            printf("%-8s %-30s %s\n", $r['method'], $r['path'], $handler);
        }
        return 0;
    }

    private function makeModule(string $name): int
    {
        if (!preg_match('/^[A-Z][a-zA-Z0-9]*$/', $name)) {
            echo "Invalid module name. Use PascalCase (e.g. Blog).\n";
            return 1;
        }

        $dir = $this->app->basePath . "/modules/{$name}";
        if (is_dir($dir)) {
            echo "Module [{$name}] already exists.\n";
            return 1;
        }

        mkdir($dir . '/views', 0775, true);

        $lower = strtolower($name);
        file_put_contents("{$dir}/Module.php", <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$name};

use Kenthu\Core\Application;
use Kenthu\Database\Connection;
use Kenthu\Database\Migrator;
use Kenthu\Database\Seeder;
use Kenthu\Queue\Queue;

final class Module
{
    public function register(Application \$app): void
    {
        \$router = \$app->router;
        require __DIR__ . '/routes.php';
    }
}
PHP
        );

        file_put_contents("{$dir}/routes.php", <<<PHP
<?php

declare(strict_types=1);

use Modules\\{$name}\\{$name}Controller;

/** @var \Kenthu\Http\Router \$router */
\$router->get('/{$lower}', [{$name}Controller::class, 'index']);
PHP
        );

        file_put_contents("{$dir}/{$name}Controller.php", <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$name};

use Kenthu\Http\Request;
use Kenthu\Http\Response;

final class {$name}Controller
{
    public function index(Request \$request): Response
    {
        return Response::json(['module' => '{$name}', 'status' => 'ok']);
    }
}
PHP
        );

        echo "Module [{$name}] created at modules/{$name}.\n";
        echo "Register \\Modules\\{$name}\\Module::class in config/app.php.\n";
        return 0;
    }

    private function migrate(): int
    {
        $migrator = new Migrator($this->app->container->make(Connection::class), $this->app->basePath . '/database/migrations');
        $ran = $migrator->migrate();
        echo $ran === [] ? "Nothing to migrate.\n" : "Migrated:\n- " . implode("\n- ", $ran) . "\n";
        return 0;
    }

    private function migrateRollback(int $steps): int
    {
        $migrator = new Migrator($this->app->container->make(Connection::class), $this->app->basePath . '/database/migrations');
        $rolled = $migrator->rollback($steps);
        echo $rolled === [] ? "Nothing to rollback.\n" : "Rolled back:\n- " . implode("\n- ", $rolled) . "\n";
        return 0;
    }

    private function makeMigration(string $name): int
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            echo "Invalid migration name. Use snake_case (e.g. create_users_table).\n";
            return 1;
        }

        $dir = $this->app->basePath . '/database/migrations';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $file = $dir . '/' . date('Y_m_d_His') . '_' . $name . '.php';
        file_put_contents($file, <<<'PHP'
<?php

declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        // $pdo->exec('CREATE TABLE ...');
    },
    'down' => static function (PDO $pdo): void {
        // $pdo->exec('DROP TABLE IF EXISTS ...');
    },
];
PHP
        );

        echo "Created migration: {$file}\n";
        return 0;
    }

    private function dbSeed(?string $only): int
    {
        $seeder = new Seeder($this->app->container->make(Connection::class), $this->app->basePath . '/database/seeders');
        $ran = $seeder->run($only);
        echo $ran === [] ? "No seeders executed.\n" : "Seeded:\n- " . implode("\n- ", $ran) . "\n";
        return 0;
    }

    private function scheduleRun(): int
    {
        $scheduler = $this->app->container->make(Scheduler::class);
        $ran = $scheduler->runDue();
        echo $ran === [] ? "No scheduled tasks due.\n" : "Ran tasks:\n- " . implode("\n- ", $ran) . "\n";
        return 0;
    }

    private function queueWork(): int
    {
        $queue = $this->app->container->make(Queue::class);
        $processed = $queue->workNext();
        echo $processed ? "Processed 1 queued job.\n" : "Queue is empty.\n";
        return 0;
    }

    private function help(): int
    {
        echo <<<TXT
Kenthu Framework CLI

Commands:
  serve [host:port]       Start local PHP dev server (default 127.0.0.1:8000)
  route:list              List all registered routes
  make:module <Name>      Scaffold a new feature module
  make:migration <name>   Create a new database migration file
  migrate                 Run pending database migrations
  migrate:rollback [n]    Rollback last n migrations
  db:seed [name]          Run database seeders
  queue:work              Process next pending job in queue
  schedule:run            Run due scheduled tasks

TXT;
        return 0;
    }
}
