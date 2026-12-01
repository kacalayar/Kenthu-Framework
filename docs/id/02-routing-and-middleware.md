# Routing & Middleware

## Mendefinisikan Route

Daftarkan route di dalam `routes.php` masing-masing modul:

```php
$router->get('/users', [UserController::class, 'index']);
$router->get('/users/{id}', fn (Request $req) => Response::json(['id' => $req->param('id')]));
$router->resource('/posts', PostController::class);
```

## Route Group

```php
$router->group(['prefix' => '/api/v1', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->post('/orders', [OrderController::class, 'store']);
});
```

## Membuat Middleware

Implementasikan `Kenthu\Http\MiddlewareInterface`:

```php
final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if ($request->header('authorization') === null) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }
        return $next($request);
    }
}
```

## Proteksi CSRF

`CsrfMiddleware` aktif secara global untuk semua request web yang mengubah state (`POST`, `PUT`, `DELETE`). Sertakan `@csrf` di dalam form `.kth.php` atau kirim header `X-CSRF-TOKEN`.

Request ke `/api/*` atau yang membawa header `Authorization: Bearer ...` otomatis melewati pengecekan CSRF. Untuk webhook eksternal (mis. Stripe/GitHub), daftarkan di bawah prefix `/api/webhooks/...`.
