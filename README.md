# Kenthu Framework

> **Zero-bloat, modular PHP 8.3+ framework** with clean, expressive ergonomics, built-in Tailwind CSS + Vite support, SQL-injection-safe Query Builder, and multi-node microservice readiness.

[English](README.md) | [Bahasa Indonesia](README.id.md)

---

## Features

- **Zero PHP Runtime Dependencies**: Built purely on PHP 8.3+ (`ext-pdo`, `ext-json`).
- **Modular Feature-First Architecture**: Organize code by domain in `modules/` instead of scattered global folders.
- **Expressive DX**: Fluent `Router` (with `resource()`), auto-wiring DI `Container`, `MiddlewareInterface` pipeline, `Validator`, and optional `Facades` (`DB`, `Route`, `Cache`, `Log`, `Event`, `Queue`).
- **Template Engine & Frontend**: `.kth.php` / `.blade.php` compiler (`{{ }}`, `{!! !!}`, `@if`, `@foreach`, `@csrf`, nested `@extends`/`@section`/`@yield`) + **NPM + Vite + Tailwind CSS v4** (`@vite()` / `vite()`).
- **SQLi-Safe Database & Relations**: Native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), strict identifier/operator allowlists (`join`, `orWhere`, `whereIn`, `whereNull`, `groupBy`, `paginate`), `Model` (`hasOne`, `hasMany`, `belongsTo`, `belongsToMany` + `attach`/`detach`/`sync`, eager loading `with()`), `Migrator`, `Seeder`, and `transaction()`.
- **Multi-Node & Microservice Ready**: Structured JSON `Logger`, `CorsMiddleware`, `RateLimitMiddleware`, stateless HS256 `Jwt` + `AuthMiddleware`, `HttpClient`, atomic `Queue`, `Scheduler`, `Storage`, `Mailer`, `CacheInterface` (`file`, `database`, and zero-dep `redis` with TLS & Cluster failover), `/health` & `/ready` probes, dev `DebugBarMiddleware`, and `Dockerfile`.
- **Optional Ecosystem Modules**: Drop-in `Horizon` (queue monitor), `Telescope` (dev inspector), and `Broadcast` (SSE) in `modules/`.

## Quick Start

```bash
composer install
npm install
npm run build
cp .env.example .env
php bin/kenthu serve
```

Open `http://127.0.0.1:8000` in your browser, or test the microservice probes at `/health` and `/ready`.

## Documentation

| Topic | English | Bahasa Indonesia |
|---|---|---|
| Getting Started | [01-getting-started.md](docs/en/01-getting-started.md) | [01-getting-started.md](docs/id/01-getting-started.md) |
| Routing & Middleware | [02-routing-and-middleware.md](docs/en/02-routing-and-middleware.md) | [02-routing-and-middleware.md](docs/id/02-routing-and-middleware.md) |
| Container & DI | [03-container-and-di.md](docs/en/03-container-and-di.md) | [03-container-and-di.md](docs/id/03-container-and-di.md) |
| Database & Validation | [04-database-and-validation.md](docs/en/04-database-and-validation.md) | [04-database-and-validation.md](docs/id/04-database-and-validation.md) |
| Modular Architecture | [05-modular-architecture.md](docs/en/05-modular-architecture.md) | [05-modular-architecture.md](docs/id/05-modular-architecture.md) |
| Microservices & Multi-Node | [06-microservices.md](docs/en/06-microservices.md) | [06-microservices.md](docs/id/06-microservices.md) |
| Testing, Templates & Vite | [07-testing-and-vite.md](docs/en/07-testing-and-vite.md) | [07-testing-and-vite.md](docs/id/07-testing-and-vite.md) |
| OAuth2 & Extensions | [08-oauth-and-extensions.md](docs/en/08-oauth-and-extensions.md) | [08-oauth-and-extensions.md](docs/id/08-oauth-and-extensions.md) |

## License

MIT — see [LICENSE](LICENSE).
