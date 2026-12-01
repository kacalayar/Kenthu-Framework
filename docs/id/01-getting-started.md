# Memulai (Getting Started)

## Kebutuhan Sistem

- PHP 8.3+ (`ext-pdo`, `ext-json`)
- Composer 2.x
- Node.js 20+ & NPM (untuk Vite + Tailwind CSS)

## Instalasi

```bash
composer install
npm install
npm run build
cp .env.example .env
```

## Menjalankan Server Lokal

```bash
php bin/kenthu serve
```

Buka `http://127.0.0.1:8000` untuk melihat halaman starter, atau cek `/health` dan `/ready`.

## Struktur Direktori

- `config/` — Konfigurasi aplikasi (`app.php`)
- `modules/` — Modul fitur (`Welcome/`, dll.)
- `public/` — Web root (`index.php`, hasil build Vite di `public/build/`)
- `resources/` — Source Tailwind CSS & JS
- `src/` — Inti framework Kenthu (`Kenthu\`)
- `tests/` — Test suite PHPUnit
