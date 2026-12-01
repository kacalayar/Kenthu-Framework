# Routing & Middleware

## Defining Routes

Register routes inside your module's `routes.php`:

```php
$router->get('/users', [UserController::class, 'index']);
$router->get('/users/{id}', fn (Request $req) => Response::json(['id' => $req->param('id')]));
$router->resource('/posts', PostController::class);
```

## Route Groups

```php
$router->group(['prefix' => '/api/v1', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->post('/orders', [OrderController::class, 'store']);
});
```

## Writing Middleware

Implement `Kenthu\Http\MiddlewareInterface`:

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

## CSRF Protection

`CsrfMiddleware` is enabled globally for all state-changing web requests (`POST`, `PUT`, `DELETE`). Include `@csrf` inside `.kth.php` forms or send `X-CSRF-TOKEN`.

Requests to `/api/*` or carrying an `Authorization: Bearer ...` header automatically bypass CSRF checks. For external webhooks (e.g. Stripe/GitHub), mount them under `/api/webhooks/...`.
