# LLM.md — Kenthu Framework Development & Contribution Guide

This file provides high-signal context for AI coding assistants and LLMs contributing to **Kenthu Framework**.

## Core Philosophy

- **Zero PHP Runtime Dependencies**: Only `php: ^8.3`, `ext-pdo`, and `ext-json` are required in production. Do not add external Composer runtime packages.
- **Ponytail Minimalism**: Write the smallest complete, readable solution. Avoid premature abstractions, wrapper layers, or speculative features.
- **Strict Types**: Every PHP file must begin with `declare(strict_types=1);`.
- **Feature-First Modularity**: Application features live in `modules/<Name>/` (`Module.php`, `routes.php`, Controllers, Views) and are registered in `config/app.php`.

## Architecture Map

- `src/Core/` — `Application`, `Container` (Reflection auto-wiring), `Config`, `EventDispatcher`, `ExceptionHandler`, `Logger` (JSON), `Translator` (`__()`), `CacheInterface` (`Cache`, `DatabaseCache`, `RedisCache` with TLS + Cluster failover).
- `src/Http/` — `Request`, `Response`, `Router` (`resource()`, `group()`), `CorsMiddleware`, `CsrfMiddleware`, `DebugBarMiddleware`, `RateLimitMiddleware`, `Session`, `SignedUrl`, `HttpClient`.
- `src/Database/` — `Connection` (`transaction()`, query log), `QueryBuilder` (allowlisted identifiers/operators, `join`, `orWhere`, `whereIn`, `whereNull`, `groupBy`, `paginate`), `Model` (`hasOne`, `hasMany`, `belongsTo`, `belongsToMany` + `attach`/`detach`/`sync`, `save`, `delete`, `restore`, `forceDelete`, `withTrashed`, `onlyTrashed`, `$timestamps`, `$softDeletes`, `$hidden`), `Migrator`, `Seeder`.
- `src/View/` — `View` + `TemplateEngine` (`.kth.php`/`.blade.php` compiler: `{{ }}`, `{!! !!}`, `@if`, `@foreach`, `@csrf`, `@vite`, nested `@extends`/`@section`/`@yield`).
- `src/Auth/` & `src/Security/` — `Jwt` (HS256), `AuthMiddleware`, `Gate`, `Crypt` (AES-256-GCM), `Hash`.
- `src/Facades/` — `Facade`, `DB`, `Route`, `Cache`, `Log`, `Event`, `Queue`, `Gate`.
- `src/Storage/`, `src/Mail/`, `src/Queue/`, `src/Validation/`, `src/Console/` — `Storage`, `Mailer`, `Queue`, `Validator`, `Cli` (`bin/kenthu`), `Scheduler`.
- `modules/` — `Welcome` (default) + optional `Horizon`, `Telescope`, `Broadcast`.
- `resources/` & `public/build/` — Tailwind CSS v4 + Vite (`npm run dev` / `npm run build`).
- `docs/en/` & `docs/id/` — Bilingual modular documentation.

## Non-Negotiable Security Rules

1. **SQL Injection**: Never interpolate user input into SQL. `QueryBuilder` must validate all table/column identifiers via `assertIdentifier()` and bind all values with `?` (`PDO::ATTR_EMULATE_PREPARES => false`).
2. **XSS**: Always escape HTML output with `e()` or `{{ $var }}`. Use `{!! $var !!}` only for trusted HTML.
3. **CSRF**: `CsrfMiddleware` is global for web state-changing requests (`POST`, `PUT`, `DELETE`). Web forms must include `@csrf`. Stateless APIs (`/api/*` or `Authorization: Bearer ...`) bypass CSRF; mount external webhooks under `/api/webhooks/...`.
4. **Path Traversal**: All file operations must go through `Storage` (`resolveSafePath()`).
5. **Production Safety**: Never expose stack traces or `DebugBarMiddleware` when `APP_ENV=production` or `APP_DEBUG=false`.

## Development & Contribution Workflow

1. Scaffold new modules with `php bin/kenthu make:module <Name>` or migrations with `php bin/kenthu make:migration <name>`.
2. Add PHPUnit tests under `tests/` (use `Tests\FeatureTestCase` for HTTP route tests).
3. Update both `docs/en/` and `docs/id/` if public APIs or CLI commands change.
4. Verify before committing:

```bash
php vendor/bin/phpunit --testdox
npm run build
php bin/kenthu route:list
```
