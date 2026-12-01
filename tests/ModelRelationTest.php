<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Database\BelongsToManyRelation;
use Kenthu\Database\Connection;
use Kenthu\Database\Model;
use PHPUnit\Framework\TestCase;

final class ModelRelationTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->db->pdo()->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');
        $this->db->pdo()->exec('CREATE TABLE profiles (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, bio TEXT)');
        $this->db->pdo()->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, title TEXT)');
        $this->db->pdo()->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');
        $this->db->pdo()->exec('CREATE TABLE role_user (user_id INTEGER, role_id INTEGER)');

        Model::setConnectionResolver(fn (): Connection => $this->db);
    }

    public function testHasOneHasManyBelongsToAndEagerLoading(): void
    {
        $alice = TestUser::create(['name' => 'Alice']);
        $bob = TestUser::create(['name' => 'Bob']);

        TestProfile::create(['user_id' => $alice->id, 'bio' => 'PHP Developer']);
        TestPost::create(['user_id' => $alice->id, 'title' => 'Post 1']);
        TestPost::create(['user_id' => $alice->id, 'title' => 'Post 2']);
        TestPost::create(['user_id' => $bob->id, 'title' => 'Bob Post']);

        // Lazy loading
        $fetchedAlice = TestUser::find($alice->id);
        $this->assertNotNull($fetchedAlice);
        $this->assertSame('PHP Developer', $fetchedAlice->profile->bio);
        $this->assertCount(2, $fetchedAlice->posts);

        // BelongsTo
        $post = TestPost::where('title', '=', 'Bob Post')->first();
        $this->assertNotNull($post);
        $this->assertSame('Bob', $post->user->name);

        // Eager loading (with)
        $users = TestUser::with('posts', 'profile')->orderBy('id', 'ASC')->get();
        $this->assertCount(2, $users);
        $this->assertCount(2, $users[0]->posts);
        $this->assertSame('PHP Developer', $users[0]->profile->bio);
        $this->assertCount(1, $users[1]->posts);
        $this->assertNull($users[1]->profile);

        // JSON serialization includes eager-loaded relations
        $arr = $users[0]->toArray();
        $this->assertCount(2, $arr['posts']);
        $this->assertSame('PHP Developer', $arr['profile']['bio']);
    }

    public function testBelongsToManyLazyAndEager(): void
    {
        $alice = TestUser::create(['name' => 'Alice']);
        $bob = TestUser::create(['name' => 'Bob']);
        $adminRole = TestRole::create(['name' => 'admin']);
        $editorRole = TestRole::create(['name' => 'editor']);
        $viewerRole = TestRole::create(['name' => 'viewer']);

        // attach() single & multiple
        $alice->roles()->attach([$adminRole->id, $editorRole->id]);
        $bob->roles()->attach($editorRole->id);

        // Lazy loading
        $fetchedAlice = TestUser::find($alice->id);
        $this->assertNotNull($fetchedAlice);
        $this->assertCount(2, $fetchedAlice->roles);

        // Eager loading
        $users = TestUser::with('roles')->orderBy('id', 'ASC')->get();
        $this->assertCount(2, $users[0]->roles);
        $this->assertCount(1, $users[1]->roles);
        $this->assertSame('editor', $users[1]->roles[0]->name);

        // detach() and sync()
        $alice->roles()->detach($adminRole->id);
        $this->assertCount(1, $alice->roles()->get());

        $alice->roles()->sync([$viewerRole->id, $adminRole->id]);
        $this->assertCount(2, $alice->roles()->get());
    }

    public function testSaveHiddenTimestampsAndSoftDeletes(): void
    {
        $this->db->pdo()->exec('CREATE TABLE accounts (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, password TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)');

        $acc = new TestAccount(['email' => 'a@b.test', 'password' => 'hashed']);
        $acc->save();
        $this->assertNotNull($acc->created_at);

        // $hidden hides password in toArray()
        $arr = $acc->toArray();
        $this->assertArrayNotHasKey('password', $arr);
        $this->assertSame('a@b.test', $arr['email']);

        // Soft delete hides from default query, visible via withTrashed() & onlyTrashed()
        $this->assertTrue($acc->delete());
        $this->assertNull(TestAccount::find($acc->id));
        $this->assertNotNull(TestAccount::withTrashed()->where('id', '=', $acc->id)->first());
        $this->assertCount(1, TestAccount::onlyTrashed()->get());

        // Restore brings it back, forceDelete removes permanently
        $this->assertTrue($acc->restore());
        $this->assertNotNull(TestAccount::find($acc->id));
        $this->assertTrue($acc->forceDelete());
        $this->assertNull(TestAccount::withTrashed()->where('id', '=', $acc->id)->first());
    }
}

final class TestAccount extends Model
{
    protected static string $table = 'accounts';
    protected static bool $timestamps = true;
    protected static bool $softDeletes = true;
    protected array $hidden = ['password'];
}

final class TestUser extends Model
{
    protected static string $table = 'users';

    public function profile(): array
    {
        return $this->hasOne(TestProfile::class, 'user_id');
    }

    public function posts(): array
    {
        return $this->hasMany(TestPost::class, 'user_id');
    }

    public function roles(): BelongsToManyRelation
    {
        return $this->belongsToMany(TestRole::class, 'role_user', 'user_id', 'role_id');
    }
}

final class TestRole extends Model
{
    protected static string $table = 'roles';
}

final class TestProfile extends Model
{
    protected static string $table = 'profiles';
}

final class TestPost extends Model
{
    protected static string $table = 'posts';

    public function user(): array
    {
        return $this->belongsTo(TestUser::class, 'user_id');
    }
}
