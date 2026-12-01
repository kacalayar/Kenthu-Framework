# Database & Validation

## SQL-Injection-Safe Query Builder

`Kenthu\Database\Connection` uses native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) and `QueryBuilder` validates every table, column, and operator against strict allowlists.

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

Supported drivers in `.env`: `sqlite`, `mysql`, `pgsql`.

## Database Migrations

```bash
php bin/kenthu make:migration create_users_table
php bin/kenthu migrate
php bin/kenthu migrate:rollback
```

## Models & Table Relations (`hasOne`, `hasMany`, `belongsTo`, `belongsToMany`, `with`)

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

// Eager loading (avoids N+1 queries)
$users = User::with('profile', 'posts', 'roles')->get();

// Pivot helpers: attach, detach, sync
$user->roles()->attach([1, 2]);
$user->roles()->detach(2);
$user->roles()->sync([1, 3]);
```

## Request Validation

```php
$data = $request->validate([
    'email' => 'required|email',
    'name'  => 'required|min:3|max:100',
    'age'   => 'numeric',
]);
```

Invalid input throws `ValidationException` and automatically returns HTTP `422` JSON errors.
