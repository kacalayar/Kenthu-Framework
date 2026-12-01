# Getting Started

## Requirements

- PHP 8.3+ (`ext-pdo`, `ext-json`)
- Composer 2.x
- Node.js 20+ & NPM (for Vite + Tailwind CSS)

## Installation

```bash
composer install
npm install
npm run build
cp .env.example .env
```

## Running Locally

```bash
php bin/kenthu serve
```

Visit `http://127.0.0.1:8000` for the starter page, or check `/health` and `/ready`.

## Directory Structure

- `config/` — Application configuration (`app.php`)
- `modules/` — Feature modules (`Welcome/`, etc.)
- `public/` — Web root (`index.php`, compiled Vite assets in `public/build/`)
- `resources/` — Tailwind CSS & JS source files
- `src/` — Core Kenthu framework classes (`Kenthu\`)
- `tests/` — PHPUnit test suite
