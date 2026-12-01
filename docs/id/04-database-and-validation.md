# Database & Validasi

## Query Builder Aman SQL Injection

`Kenthu\Database\Connection` memakai native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) dan `QueryBuilder` memvalidasi setiap nama tabel, kolom, serta operator dengan allowlist ketat.

```php
$users = $db->table('users')
    ->select(['users.id', 'users.name', 'profiles.bio'])
    ->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
    ->where('users.role', '=', 'admin')
    ->orderBy('users.id', 'DESC')
    ->limit(10)
    ->get();
// Pagination
$page = $db->table('users')->orderBy('id', 'DESC')->paginate(perPage: 15, page: 1);
```

Driver yang didukung di `.env`: `sqlite`, `mysql`, `pgsql`.

## Database Migrations

```bash
php bin/kenthu make:migration create_users_table
php bin/kenthu migrate
php bin/kenthu migrate:rollback
```

## Model & Relasi Antar Tabel (`hasOne`, `hasMany`, `belongsTo`, `belongsToMany`, `with`)

```php
use Kenthu\Database\Model;

final class User extends Model
{
    public function profile(): array
    {
        return $this->hasOne(Profile::class, 'user_id');
    }

    public function posts(): array
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    public function roles(): \Kenthu\Database\BelongsToManyRelation
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }
}

// Eager loading (mencegah N+1 query)
$users = User::with('profile', 'posts', 'roles')->get();

// Helper pivot: attach, detach, sync
$user->roles()->attach([1, 2]);
$user->roles()->detach(2);
$user->roles()->sync([1, 3]);
```

## Validasi Request

```php
$data = $request->validate([
    'email' => 'required|email',
    'name'  => 'required|min:3|max:100',
    'age'   => 'numeric',
]);
```

Input yang tidak valid akan melempar `ValidationException` dan otomatis mengembalikan JSON error HTTP `422`.
