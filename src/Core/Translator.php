<?php

declare(strict_types=1);

namespace Kenthu\Core;

/**
 * Lightweight multi-language translator reading PHP arrays from lang/<locale>/<group>.php.
 */
final class Translator
{
    /** @var array<string, array<string, string>> */
    private array $loaded = [];

    public function __construct(
        private readonly string $langPath,
        private string $locale = 'en',
        private readonly string $fallbackLocale = 'en'
    ) {
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /** @param array<string, string|int> $replace */
    public function get(string $key, array $replace = []): string
    {
        if (!str_contains($key, '.')) {
            return $key;
        }

        [$group, $item] = explode('.', $key, 2);
        $line = $this->loadGroup($this->locale, $group)[$item]
            ?? $this->loadGroup($this->fallbackLocale, $group)[$item]
            ?? $key;

        foreach ($replace as $k => $v) {
            $line = str_replace(':' . $k, (string) $v, $line);
        }

        return $line;
    }

    /** @return array<string, string> */
    private function loadGroup(string $locale, string $group): array
    {
        $cacheKey = "{$locale}.{$group}";
        if (isset($this->loaded[$cacheKey])) {
            return $this->loaded[$cacheKey];
        }

        $file = rtrim($this->langPath, '/\\') . "/{$locale}/{$group}.php";
        if (!is_file($file)) {
            return $this->loaded[$cacheKey] = [];
        }

        $data = require $file;
        return $this->loaded[$cacheKey] = is_array($data) ? $data : [];
    }
}
