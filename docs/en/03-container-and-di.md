# Container & Dependency Injection

Kenthu includes an auto-wiring DI `Container` powered by PHP `ReflectionClass`.

## Auto-Wiring

Controllers and services with typed constructor parameters are resolved automatically:

```php
final class OrderController
{
    public function __construct(
        private readonly Connection $db,
        private readonly Logger $logger
    ) {}
}
```

## Manual Bindings & Singletons

```php
$app->container->bind(PaymentGateway::class, StripeGateway::class);
$app->container->singleton(CacheService::class, fn ($c) => new CacheService());
```
