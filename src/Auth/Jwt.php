<?php

declare(strict_types=1);

namespace Kenthu\Auth;

use RuntimeException;

/**
 * Zero-dependency stateless HS256 JWT encoder/decoder using timing-safe hash_equals.
 */
final class Jwt
{
    /** @param array<string, mixed> $payload */
    public static function encode(array $payload, string $secret, int $ttlSeconds = 3600): string
    {
        if ($secret === '') {
            throw new RuntimeException('JWT secret cannot be empty.');
        }

        $now = time();
        $claims = array_merge(['iat' => $now, 'exp' => $now + $ttlSeconds], $payload);

        $header = self::b64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $body = self::b64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $sig = self::b64UrlEncode(hash_hmac('sha256', "{$header}.{$body}", $secret, true));

        return "{$header}.{$body}.{$sig}";
    }

    /** @return array<string, mixed> */
    public static function decode(string $token, string $secret): array
    {
        if ($secret === '') {
            throw new RuntimeException('JWT secret cannot be empty.', 401);
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid JWT format.', 401);
        }

        [$headerB64, $bodyB64, $sigB64] = $parts;
        $header = json_decode(self::b64UrlDecode($headerB64), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            throw new RuntimeException('Unsupported JWT algorithm.', 401);
        }

        $expectedSig = self::b64UrlEncode(hash_hmac('sha256', "{$headerB64}.{$bodyB64}", $secret, true));

        if (!hash_equals($expectedSig, $sigB64)) {
            throw new RuntimeException('Invalid JWT signature.', 401);
        }

        $payload = json_decode(self::b64UrlDecode($bodyB64), true);
        if (!is_array($payload)) {
            throw new RuntimeException('Invalid JWT payload.', 401);
        }

        if (isset($payload['exp']) && time() > (int) $payload['exp']) {
            throw new RuntimeException('JWT token expired.', 401);
        }

        return $payload;
    }

    private static function b64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url encoding.', 401);
        }
        return $decoded;
    }
}
