<?php

declare(strict_types=1);

namespace Kenthu\Security;

/**
 * Password hashing helper using PHP's native PASSWORD_DEFAULT (bcrypt/argon2).
 */
final class Hash
{
    public static function make(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    public static function check(string $plain, string $hashed): bool
    {
        return password_verify($plain, $hashed);
    }
}
