# Microservice & Docker

Kenthu siap digunakan untuk deployment microservice stateless.

## Fitur Bawaan Microservice

- **Health & Readiness Probes**: `GET /health` (liveness) dan `GET /ready` (mengecek koneksi database).
- **CORS Middleware**: Dikonfigurasi melalui `CORS_ALLOWED_ORIGINS` di `.env` dan `config/app.php`.
- **Structured JSON Logger**: `Kenthu\Core\Logger` menulis log berformat JSON ke `stderr` atau `stdout`.
- **HTTP Client Antar-Service**:

```php
$client = new \Kenthu\Http\HttpClient(timeoutSeconds: 5);
$res = $client->post('http://users-service:8000/api/verify', ['token' => $token]);
```

- **Stateless JWT Auth & Rate Limiting**:
  - `Kenthu\Auth\Jwt::encode($payload, $secret)` / `Jwt::decode($token, $secret)` (HS256, zero dependencies)
  - `Kenthu\Auth\AuthMiddleware` (`Authorization: Bearer <token>`)
  - `Kenthu\Http\RateLimitMiddleware` (fixed-window `429 Too Many Requests`)
- **Dukungan Multi-Node (`CACHE_DRIVER=database|redis` & Atomic Queue)**:
  - Set `CACHE_DRIVER=database` atau `CACHE_DRIVER=redis` (`REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_DB`, `REDIS_TLS=true`, `REDIS_CLUSTER_NODES=10.0.0.1:6379,10.0.0.2:6379`) di `.env` agar `CacheInterface` dan `RateLimitMiddleware` berbagi state antar replica/node tanpa ekstensi PHP tambahan.
  - `Queue::workNext()` menggunakan atomic `locked_at` claiming sehingga worker paralel di banyak node tidak pernah mengeksekusi job yang sama dua kali.

## Menjalankan dengan Docker

```bash
docker build -t kenthu-service .
docker run -p 8000:8000 kenthu-service
```
