# Modular Architecture

Kenthu organizes applications by **feature modules** under `modules/`.

## Scaffold a New Module

```bash
php bin/kenthu make:module Blog
```

This creates:
- `modules/Blog/Module.php`
- `modules/Blog/routes.php`
- `modules/Blog/BlogController.php`
- `modules/Blog/views/`

## Enable the Module

Add `\Modules\Blog\Module::class` to `config/app.php` under `'modules'`.

Verify registered routes:

```bash
php bin/kenthu route:list
```
