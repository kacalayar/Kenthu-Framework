# Contributing to Kenthu Framework

Thank you for considering contributing to **Kenthu Framework**!

## Guidelines

1. **Keep it minimal (Ponytail principle)**: Avoid unnecessary abstractions or external PHP runtime dependencies.
2. **Strict types**: Every PHP file must declare `declare(strict_types=1);`.
3. **Security first**: Never introduce raw unparameterized SQL, unvalidated SQL identifiers, path traversal, or unescaped HTML output (`{{ }}` / `e()`).
4. **Tests required**: Add unit/feature tests (using `FeatureTestCase` for HTTP routes) and run `php vendor/bin/phpunit` plus `npm run build` before opening a Pull Request.
5. **Bilingual docs**: Keep `docs/en/` and `docs/id/` in sync when adding or changing public APIs.

## Local Workflow

```bash
composer install
npm install
php vendor/bin/phpunit --testdox
npm run build
php bin/kenthu route:list
```
