<?php

declare(strict_types=1);

namespace Kenthu\Http;

use Kenthu\Core\Config;
use Kenthu\Database\Connection;

/**
 * Injects a floating developer DebugBar into HTML responses when APP_DEBUG=true and APP_ENV!=production.
 */
final class DebugBarMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Connection $db
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        $enabled = (bool) $this->config->get('app.debug', false)
            && $this->config->get('app.env', 'local') !== 'production';

        if (!$enabled) {
            return $next($request);
        }

        $this->db->enableQueryLog();
        $start = hrtime(true);
        $response = $next($request);
        $elapsedMs = round((hrtime(true) - $start) / 1_000_000, 2);

        $contentType = $response->headers()['Content-Type'] ?? '';
        $pos = strrpos($response->body, '</body>');
        if (!str_contains($contentType, 'text/html') || $pos === false) {
            return $response;
        }

        $queries = $this->db->getQueryLog();
        $memoryMb = round(memory_get_peak_usage(true) / 1048576, 2);
        $bar = $this->renderBar($request, $response, $elapsedMs, $memoryMb, $queries);

        $updatedBody = substr_replace($response->body, $bar . "\n</body>", $pos, 7);
        return new Response($updatedBody, $response->status, $response->headers());
    }

    /** @param list<array{sql: string, ms: float}> $queries */
    private function renderBar(Request $request, Response $response, float $ms, float $memMb, array $queries): string
    {
        $queryCount = count($queries);
        $env = (string) $this->config->get('app.env', 'local');
        $queryList = '';
        foreach ($queries as $q) {
            $queryList .= '<div style="padding:3px 0;border-bottom:1px solid #27272a;font-family:monospace">'
                . '<span style="color:#fb7185">' . e((string) $q['ms']) . 'ms</span> '
                . e($q['sql']) . '</div>';
        }
        if ($queryList === '') {
            $queryList = '<div style="color:#71717a">No queries executed.</div>';
        }

        return <<<HTML
<div id="kenthu-debugbar" style="position:fixed;bottom:0;left:0;right:0;z-index:99999;background:#09090b;color:#e4e4e7;border-top:1px solid #27272a;font-family:ui-sans-serif,system-ui,sans-serif;font-size:12px">
    <details>
        <summary style="cursor:pointer;display:flex;gap:16px;align-items:center;padding:8px 16px;list-style:none">
            <strong style="color:#f43f5e">Kenthu Debug</strong>
            <span>{$request->method} {$this->esc($request->path)} &rarr; {$response->status}</span>
            <span>Time: <b>{$ms}ms</b></span>
            <span>Mem: <b>{$memMb}MB</b></span>
            <span>SQL: <b>{$queryCount}</b></span>
            <span style="margin-left:auto;color:#a1a1aa">PHP {$this->esc(PHP_VERSION)} &middot; {$this->esc($env)}</span>
        </summary>
        <div style="max-height:180px;overflow:auto;padding:8px 16px;background:#18181b;border-top:1px solid #27272a">
            {$queryList}
        </div>
    </details>
</div>
HTML;
    }

    private function esc(string $val): string
    {
        return e($val);
    }
}
