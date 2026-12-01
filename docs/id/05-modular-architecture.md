# Arsitektur Modular

Kenthu mengorganisasi aplikasi berdasarkan **modul fitur** di dalam folder `modules/`.

## Membuat Modul Baru

```bash
php bin/kenthu make:module Blog
```

Perintah ini membuat:
- `modules/Blog/Module.php`
- `modules/Blog/routes.php`
- `modules/Blog/BlogController.php`
- `modules/Blog/views/`

## Mengaktifkan Modul

Tambahkan `\Modules\Blog\Module::class` ke `config/app.php` pada bagian `'modules'`.

Cek daftar route yang terdaftar:

```bash
php bin/kenthu route:list
```
