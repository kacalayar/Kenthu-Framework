<?php

declare(strict_types=1);

namespace Tests;

use InvalidArgumentException;
use Kenthu\Database\Connection;
use PHPUnit\Framework\TestCase;

final class QueryBuilderTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $this->db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->db->pdo()->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, role TEXT)');
    }

    public function testCrudWithPreparedStatements(): void
    {
        $id = $this->db->table('users')->insert(['name' => 'Alice', 'role' => 'admin']);
        $this->assertSame('1', (string) $id);

        $user = $this->db->table('users')->where('name', '=', 'Alice')->first();
        $this->assertNotNull($user);
        $this->assertSame('admin', $user['role']);

        $updated = $this->db->table('users')->where('id', '=', 1)->update(['role' => 'owner']);
        $this->assertSame(1, $updated);

        $deleted = $this->db->table('users')->where('id', '=', 1)->delete();
        $this->assertSame(1, $deleted);
    }

    public function testSqlInjectionPayloadInWhereValueIsNeutralized(): void
    {
        $this->db->table('users')->insert(['name' => 'Bob', 'role' => 'user']);

        $rows = $this->db->table('users')
            ->where('name', '=', "' OR '1'='1")
            ->get();

        $this->assertSame([], $rows);
    }

    public function testRejectsMaliciousTableOrColumnIdentifiers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->db->table('users; DROP TABLE users; --');
    }

    public function testRejectsDisallowedOperator(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->db->table('users')->where('name', '= 1 OR 1=1 --', 'Bob');
    }

    public function testJoinLeftJoinAndWhereIn(): void
    {
        $this->db->pdo()->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, title TEXT)');
        $uid = $this->db->table('users')->insert(['name' => 'Alice', 'role' => 'admin']);
        $this->db->table('posts')->insert(['user_id' => $uid, 'title' => 'Hello Kenthu']);

        $joined = $this->db->table('posts')
            ->select(['posts.title', 'users.name'])
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->whereIn('users.id', [$uid])
            ->get();

        $this->assertCount(1, $joined);
        $this->assertSame('Hello Kenthu', $joined[0]['title']);
        $this->assertSame('Alice', $joined[0]['name']);

        $emptyIn = $this->db->table('users')->whereIn('id', [])->get();
        $this->assertSame([], $emptyIn);
    }

    public function testRejectsMaliciousJoinIdentifier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->db->table('posts')->leftJoin('users; DROP TABLE users', 'users.id', '=', 'posts.user_id');
    }

    public function testOrWhereWhereNullAndGroupBy(): void
    {
        $this->db->table('users')->insert(['name' => 'Alice', 'role' => 'admin']);
        $this->db->table('users')->insert(['name' => 'Bob', 'role' => null]);

        $rows = $this->db->table('users')
            ->where('role', '=', 'admin')
            ->orWhere('name', '=', 'Bob')
            ->get();
        $this->assertCount(2, $rows);

        $nullRows = $this->db->table('users')->whereNull('role')->get();
        $this->assertCount(1, $nullRows);
        $this->assertSame('Bob', $nullRows[0]['name']);

        $notNull = $this->db->table('users')->whereNotNull('role')->groupBy('role')->get();
        $this->assertCount(1, $notNull);
    }
}
