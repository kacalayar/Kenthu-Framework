<?php

declare(strict_types=1);

namespace Kenthu\View;

use RuntimeException;

/**
 * Minimal isolated PHP template renderer with Vite asset tag support.
 */
final class View
{
    private static string $basePath = '';

    public static function setBasePath(string $basePath): void
    {
        self::$basePath = rtrim($basePath, '/\\');
    }

    /** @param array<string, mixed> $data */
    public static function render(string $filePath, array $data = []): string
    {
        if (!is_file($filePath)) {
            throw new RuntimeException("View file [{$filePath}] not found.");
        }

        if (str_ends_with($filePath, '.kth.php') || str_ends_with($filePath, '.blade.php')) {
            $cacheDir = (self::$basePath !== '' ? self::$basePath : sys_get_temp_dir()) . '/storage/views';
            TemplateEngine::clearSections();
            return (new TemplateEngine($cacheDir))->render($filePath, $data);
        }

        $render = static function (string $__path, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__path;
            return (string) ob_get_clean();
        };

        return $render($filePath, $data);
    }

    /** @param list<string> $entries */
    public static function viteTags(array $entries): string
    {
        $hotFile = self::$basePath . '/public/hot';
        if (is_file($hotFile)) {
            $devServer = trim((string) file_get_contents($hotFile)) ?: 'http://localhost:5173';
            $tags = ['<script type="module" src="' . e($devServer) . '/@vite/client"></script>'];
            foreach ($entries as $entry) {
                $tags[] = str_ends_with($entry, '.css')
                    ? '<link rel="stylesheet" href="' . e($devServer . '/' . ltrim($entry, '/')) . '">'
                    : '<script type="module" src="' . e($devServer . '/' . ltrim($entry, '/')) . '"></script>';
            }
            return implode("\n    ", $tags);
        }

        $manifestPath = self::$basePath . '/public/build/.vite/manifest.json';
        if (!is_file($manifestPath)) {
            $manifestPath = self::$basePath . '/public/build/manifest.json';
        }
        if (!is_file($manifestPath)) {
            return '';
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return '';
        }

        $tags = [];
        foreach ($entries as $entry) {
            $item = $manifest[$entry] ?? null;
            if (!is_array($item) || !isset($item['file'])) {
                continue;
            }

            $file = '/build/' . ltrim((string) $item['file'], '/');
            if (str_ends_with($file, '.css')) {
                $tags[] = '<link rel="stylesheet" href="' . e($file) . '">';
            } else {
                $tags[] = '<script type="module" src="' . e($file) . '"></script>';
                foreach ($item['css'] ?? [] as $css) {
                    $tags[] = '<link rel="stylesheet" href="' . e('/build/' . ltrim((string) $css, '/')) . '">';
                }
            }
        }

        return implode("\n    ", $tags);
    }
}
