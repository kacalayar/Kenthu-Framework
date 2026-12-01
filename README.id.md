# Kenthu Framework

> **Framework PHP 8.3+ modular tanpa bloat** dengan gaya yang ekspresif dan bersih, dukungan bawaan Tailwind CSS + Vite, Query Builder aman dari SQL Injection, dan siap untuk arsitektur microservice multi-node.

[English](README.md) | [Bahasa Indonesia](README.id.md)

---

## Fitur Utama

- **Zero PHP Runtime Dependencies**: Murni di atas PHP 8.3+ (`ext-pdo`, `ext-json`).
- **Arsitektur Modular (Feature-First)**: Kelompokkan fitur per modul di `modules/`, mudah dipasang dan dilepas.
- **DX Ekspresif**: `Router` (termasuk `resource()`), auto-wiring DI `Container`, pipeline `MiddlewareInterface`, `Validator`, dan `Facades` opsional (`DB`, `Route`, `Cache`, `Log`, `Event`, `Queue`).
- **Template Engine & Frontend**: Compiler `.kth.php` / `.blade.php` (`{{ }}`, `{!! !!}`, `@if`, `@foreach`, `@csrf`, nested `@extends`/`@section`/`@yield`) + **NPM + Vite + Tailwind CSS v4** (`@vite()` / `vite()`).
- **Database Aman SQLi & Relasi**: Native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), allowlist identifier/operator ketat (`join`, `orWhere`, `whereIn`, `whereNull`, `groupBy`, `paginate`), `Model` (`hasOne`, `hasMany`, `belongsTo`, `belongsToMany` + `attach`/`detach`/`sync`, eager loading `with()`), `Migrator`, `Seeder`, dan `transaction()`.
- **Siap Microservice & Multi-Node**: JSON `Logger`, `CorsMiddleware`, `RateLimitMiddleware`, stateless HS256 `Jwt` + `AuthMiddleware`, `HttpClient`, atomic `Queue`, `Scheduler`, `Storage`, `Mailer`, `CacheInterface` (`file`, `database`, dan `redis` tanpa ekstensi dengan TLS & Cluster failover), probe `/health` & `/ready`, `DebugBarMiddleware` di mode dev, serta `Dockerfile`.
- **Modul Ekosistem Opsional**: `Horizon` (queue monitor), `Telescope` (dev inspector), dan `Broadcast` (SSE) di `modules/`.

## Mulai Cepat

```bash
composer install
npm install
npm run build
cp .env.example .env
php bin/kenthu serve
```

Buka `http://127.0.0.1:8000` di browser, atau cek endpoint microservice `/health` dan `/ready`.

## Dokumentasi

| Topik | English | Bahasa Indonesia |
|---|---|---|
| Memulai | [01-getting-started.md](docs/en/01-getting-started.md) | [01-getting-started.md](docs/id/01-getting-started.md) |
| Routing & Middleware | [02-routing-and-middleware.md](docs/en/02-routing-and-middleware.md) | [02-routing-and-middleware.md](docs/id/02-routing-and-middleware.md) |
| Container & DI | [03-container-and-di.md](docs/en/03-container-and-di.md) | [03-container-and-di.md](docs/id/03-container-and-di.md) |
| Database & Validasi | [04-database-and-validation.md](docs/en/04-database-and-validation.md) | [04-database-and-validation.md](docs/id/04-database-and-validation.md) |
| Arsitektur Modular | [05-modular-architecture.md](docs/en/05-modular-architecture.md) | [05-modular-architecture.md](docs/id/05-modular-architecture.md) |
| Microservice & Multi-Node | [06-microservices.md](docs/en/06-microservices.md) | [06-microservices.md](docs/id/06-microservices.md) |
| Testing, Template & Vite | [07-testing-and-vite.md](docs/en/07-testing-and-vite.md) | [07-testing-and-vite.md](docs/id/07-testing-and-vite.md) |
| OAuth2 & Ekstensi | [08-oauth-and-extensions.md](docs/en/08-oauth-and-extensions.md) | [08-oauth-and-extensions.md](docs/id/08-oauth-and-extensions.md) |

## Lisensi

MIT — lihat [LICENSE](LICENSE).
