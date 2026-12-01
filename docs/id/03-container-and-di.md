# Container & Dependency Injection

Kenthu menyediakan DI `Container` auto-wiring berbasis `ReflectionClass`.

## Auto-Wiring

Controller dan service dengan parameter constructor bertipe class akan di-resolve otomatis:

```php
final class OrderController
{
    public function __construct(
        private readonly Connection $db,
        private readonly Logger $logger
    ) {}
}
```

## Binding Manual & Singleton

```php
$app->container->bind(PaymentGateway::class, StripeGateway::class);
$app->container->singleton(CacheService::class, fn ($c) => new CacheService());
```
