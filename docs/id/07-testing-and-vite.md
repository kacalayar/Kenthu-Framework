# Testing & Frontend (NPM + Vite + Tailwind CSS)

## PHPUnit

```bash
vendor/bin/phpunit
```

Seluruh test berjalan secara in-memory (`sqlite::memory:`) tanpa perlu setup database eksternal.

## Alur Kerja Frontend (Vite + Tailwind CSS v4)

- **Development (HMR)**: `npm run dev`
- **Production Build**: `npm run build` (menghasilkan bundle di `public/build/` beserta `manifest.json`)

Gunakan helper `vite()` di dalam file view PHP:

```php
<?= vite('resources/css/app.css', 'resources/js/app.js') ?>
```

## Template Engine (`.kth.php` / `.blade.php`) & Facades

- View berakhiran `.kth.php` atau `.blade.php` dikompilasi & di-cache ke `storage/views/`, mendukung `{{ $escaped }}`, `{!! $raw !!}`, `@if/@elseif/@else/@endif`, `@foreach/@endforeach`, `@vite(...)`, serta `@extends/@section/@yield`.
- Facades opsional di `Kenthu\Facades\`: `DB`, `Route`, `Cache`, `Log`, `Event`, `Queue`.
