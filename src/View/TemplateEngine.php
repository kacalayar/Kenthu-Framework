<?php

declare(strict_types=1);

namespace Kenthu\View;

use RuntimeException;

/**
 * Lightweight template compiler supporting {{ }}, {!! !!}, @if/@foreach, @vite, and @extends/@section/@yield.
 */
final class TemplateEngine
{
    /** @var array<string, string> */
    private static array $sections = [];

    /** @var list<string> */
    private static array $sectionStack = [];

    public function __construct(private readonly string $cacheDir)
    {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
    }

    /** @param array<string, mixed> $data */
    public function render(string $templatePath, array $data = []): string
    {
        if (!is_file($templatePath)) {
            throw new RuntimeException("Template [{$templatePath}] not found.");
        }

        $compiledPath = $this->compileIfNeeded($templatePath);
        $renderFile = static function (string $__path, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__path;
                return (string) ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
        };

        $output = $renderFile($compiledPath, $data);

        if (preg_match('/^\s*@extends\([\'"](.+?)[\'"]\)/', file_get_contents($templatePath) ?: '', $m) === 1) {
            $layoutPath = dirname($templatePath) . '/' . ltrim($m[1], '/');
            if (!is_file($layoutPath)) {
                throw new RuntimeException("Layout [{$layoutPath}] not found.");
            }
            return $this->render($layoutPath, $data);
        }

        return $output;
    }

    public static function startSection(string $name): void
    {
        self::$sectionStack[] = $name;
        ob_start();
    }

    public static function endSection(): void
    {
        $name = array_pop(self::$sectionStack);
        $content = (string) ob_get_clean();
        if ($name !== null && !array_key_exists($name, self::$sections)) {
            self::$sections[$name] = $content;
        }
    }

    public static function yieldSection(string $name, string $default = ''): string
    {
        return self::$sections[$name] ?? $default;
    }

    public static function clearSections(): void
    {
        self::$sections = [];
        self::$sectionStack = [];
    }

    public function compile(string $source): string
    {
        // Strip @extends directive (handled by render)
        $compiled = preg_replace('/^\s*@extends\([\'"](.+?)[\'"]\)\s*/', '', $source) ?? $source;

        // @section('name') ... @endsection (supports nested sections via runtime stack)
        $compiled = preg_replace(
            '/@section\([\'"](.+?)[\'"]\)/',
            '<?php \\' . self::class . '::startSection(\'$1\'); ?>',
            $compiled
        ) ?? $compiled;

        $compiled = str_replace(
            '@endsection',
            '<?php \\' . self::class . '::endSection(); ?>',
            $compiled
        );

        $compiled = preg_replace('/@yield\([\'"](.+?)[\'"]\)/', '<?= \\' . self::class . '::yieldSection(\'$1\') ?>', $compiled) ?? $compiled;

        // Control structures first (using balanced parentheses)
        $compiled = $this->compileDirective($compiled, 'if', fn (string $expr) => "<?php if ({$expr}): ?>");
        $compiled = $this->compileDirective($compiled, 'elseif', fn (string $expr) => "<?php elseif ({$expr}): ?>");
        $compiled = str_replace('@else', '<?php else: ?>', $compiled);
        $compiled = str_replace('@endif', '<?php endif; ?>', $compiled);
        $compiled = str_replace('@csrf', '<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">', $compiled);
        $compiled = $this->compileDirective($compiled, 'foreach', fn (string $expr) => "<?php foreach ({$expr}): ?>");
        $compiled = str_replace('@endforeach', '<?php endforeach; ?>', $compiled);
        $compiled = $this->compileDirective($compiled, 'for', fn (string $expr) => "<?php for ({$expr}): ?>");
        $compiled = str_replace('@endfor', '<?php endfor; ?>', $compiled);
        $compiled = $this->compileDirective($compiled, 'vite', fn (string $expr) => "<?= vite({$expr}) ?>");

        // Raw & escaped echo
        $compiled = preg_replace('/\{!!\s*(.+?)\s*!!\}/s', '<?= $1 ?>', $compiled) ?? $compiled;
        $compiled = preg_replace('/\{\{\s*(.+?)\s*\}\}/s', '<?= e((string) ($1)) ?>', $compiled) ?? $compiled;

        return $compiled;
    }

    /** @param callable(string): string $formatter */
    private function compileDirective(string $source, string $name, callable $formatter): string
    {
        $offset = 0;
        $pattern = "/@{$name}\\s*\\(/";
        while (preg_match($pattern, $source, $m, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $start = $m[0][1];
            $exprStart = $start + strlen($m[0][0]);
            $depth = 1;
            $len = strlen($source);
            $i = $exprStart;
            $quote = null;

            while ($i < $len && $depth > 0) {
                $ch = $source[$i];
                if ($quote !== null) {
                    if ($ch === '\\') {
                        $i += 2;
                        continue;
                    }
                    if ($ch === $quote) {
                        $quote = null;
                    }
                } elseif ($ch === "'" || $ch === '"') {
                    $quote = $ch;
                } elseif ($ch === '(') {
                    $depth++;
                } elseif ($ch === ')') {
                    $depth--;
                }
                $i++;
            }

            if ($depth !== 0) {
                break;
            }

            $expr = substr($source, $exprStart, $i - $exprStart - 1);
            $replacement = $formatter($expr);
            $source = substr_replace($source, $replacement, $start, $i - $start);
            $offset = $start + strlen($replacement);
        }

        return $source;
    }

    private function compileIfNeeded(string $templatePath): string
    {
        $hash = hash('sha256', $templatePath);
        $compiledPath = rtrim($this->cacheDir, '/\\') . "/{$hash}.php";

        if (!is_file($compiledPath) || filemtime($templatePath) > filemtime($compiledPath)) {
            $source = file_get_contents($templatePath);
            if ($source === false) {
                throw new RuntimeException("Cannot read template [{$templatePath}].");
            }
            file_put_contents($compiledPath, $this->compile($source), LOCK_EX);
        }

        return $compiledPath;
    }
}
