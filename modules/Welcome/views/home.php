<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($appName) ?></title>
    <?= vite('resources/css/app.css', 'resources/js/app.js') ?>
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased selection:bg-rose-500 selection:text-white">
    <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-between px-6 py-12">
        <header class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-600 font-bold text-white shadow-lg shadow-rose-600/30">K</span>
                <span class="text-lg font-semibold tracking-tight"><?= e($appName) ?></span>
            </div>
            <span class="rounded-full border border-zinc-800 bg-zinc-900 px-3 py-1 text-xs font-medium text-zinc-400">
                PHP <?= e($phpVersion) ?> &middot; <?= e($env) ?>
            </span>
        </header>

        <section class="my-12">
            <h1 class="text-4xl font-bold tracking-tight text-white sm:text-5xl">
                Modular PHP, <span class="text-rose-500">zero bloat.</span>
            </h1>
            <p class="mt-4 max-w-2xl text-base leading-relaxed text-zinc-400">
                Clean, expressive ergonomics with zero PHP runtime dependencies, built-in Tailwind + Vite, SQL-injection-safe Query Builder, and microservice health probes.
            </p>

            <div class="mt-10 grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/60 p-6">
                    <h2 class="text-base font-semibold text-white">Modular Architecture</h2>
                    <p class="mt-2 text-sm text-zinc-400">
                        Organize features in <code class="rounded bg-zinc-800 px-1.5 py-0.5 text-rose-400">modules/</code>. Generate a new module with <code class="rounded bg-zinc-800 px-1.5 py-0.5 text-zinc-200">php bin/kenthu make:module Blog</code>.
                    </p>
                </div>

                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/60 p-6">
                    <h2 class="text-base font-semibold text-white">Microservice Ready</h2>
                    <p class="mt-2 text-sm text-zinc-400">
                        Built-in JSON logger, CORS middleware, HTTP client, plus live probes at
                        <a href="/health" class="text-rose-400 underline underline-offset-4 hover:text-rose-300">/health</a> and
                        <a href="/ready" class="text-rose-400 underline underline-offset-4 hover:text-rose-300">/ready</a>.
                    </p>
                </div>

                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/60 p-6">
                    <h2 class="text-base font-semibold text-white">SQLi-Safe Query Builder</h2>
                    <p class="mt-2 text-sm text-zinc-400">
                        Native PDO prepared statements with strict identifier &amp; operator allowlists across SQLite, MySQL, and PostgreSQL.
                    </p>
                </div>

                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/60 p-6">
                    <h2 class="text-base font-semibold text-white">NPM + Vite + Tailwind v4</h2>
                    <p class="mt-2 text-sm text-zinc-400">
                        Run <code class="rounded bg-zinc-800 px-1.5 py-0.5 text-zinc-200">npm run dev</code> for HMR or <code class="rounded bg-zinc-800 px-1.5 py-0.5 text-zinc-200">npm run build</code> for production assets.
                    </p>
                </div>
            </div>
        </section>

        <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-zinc-800/80 pt-6 text-xs text-zinc-500">
            <span>Kenthu Framework &middot; MIT License</span>
            <span>Edit <code class="text-zinc-300">modules/Welcome/views/home.php</code> to get started</span>
        </footer>
    </main>
</body>
</html>
