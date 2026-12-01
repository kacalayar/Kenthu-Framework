# Microservices & Docker

Kenthu is ready for stateless microservice deployments.

## Built-in Microservice Primitives

- **Health & Readiness Probes**: `GET /health` (liveness) and `GET /ready` (verifies database connectivity).
- **CORS Middleware**: Configured via `CORS_ALLOWED_ORIGINS` in `.env` and `config/app.php`.
- **Structured JSON Logger**: `Kenthu\Core\Logger` outputs JSON lines to `stderr` or `stdout` for container log collectors.
- **Service-to-Service HTTP Client**:

```php
$client = new \Kenthu\Http\HttpClient(timeoutSeconds: 5);
$res = $client->post('http://users-service:8000/api/verify', ['token' => $token]);
```

- **Stateless JWT Auth & Rate Limiting**:
  - `Kenthu\Auth\Jwt::encode($payload, $secret)` / `Jwt::decode($token, $secret)` (HS256, zero dependencies)
  - `Kenthu\Auth\AuthMiddleware` (`Authorization: Bearer <token>`)
  - `Kenthu\Http\RateLimitMiddleware` (fixed-window `429 Too Many Requests`)
- **Multi-Node Support (`CACHE_DRIVER=database|redis` & Atomic Queue)**:
  - Set `CACHE_DRIVER=database` or `CACHE_DRIVER=redis` (`REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_DB`, `REDIS_TLS=true`, `REDIS_CLUSTER_NODES=10.0.0.1:6379,10.0.0.2:6379`) in `.env` so `CacheInterface` and `RateLimitMiddleware` share state across multiple replicas with zero extra PHP extensions.
  - `Queue::workNext()` uses atomic `locked_at` claiming so parallel workers on multiple nodes never execute the same job twice.

## Running with Docker

```bash
docker build -t kenthu-service .
docker run -p 8000:8000 kenthu-service
```
