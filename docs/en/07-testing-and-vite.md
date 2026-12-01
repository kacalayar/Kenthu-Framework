# Testing & Frontend (NPM + Vite + Tailwind CSS)

## PHPUnit

```bash
vendor/bin/phpunit
```

Tests run in-memory (`sqlite::memory:`) with no external database required.

## Frontend Workflow (Vite + Tailwind CSS v4)

- **Development (HMR)**: `npm run dev`
- **Production Build**: `npm run build` (outputs to `public/build/` with `manifest.json`)

Use `vite()` in any PHP view:

```php
<?= vite('resources/css/app.css', 'resources/js/app.js') ?>
```

## Template Engine (`.kth.php` / `.blade.php`) & Facades

- Views ending in `.kth.php` or `.blade.php` are compiled & cached in `storage/views/`, supporting `{{ $escaped }}`, `{!! $raw !!}`, `@if/@elseif/@else/@endif`, `@foreach/@endforeach`, `@vite(...)`, and `@extends/@section/@yield`.
- Optional Facades in `Kenthu\Facades\`: `DB`, `Route`, `Cache`, `Log`, `Event`, `Queue`.
