<?php

declare(strict_types=1);

namespace Kenthu\Http;

/**
 * HMAC-SHA256 Signed URL generator and verifier (for email verification, downloads, etc.).
 */
final class SignedUrl
{
    public static function sign(string $url, string $secret, ?int $ttlSeconds = null): string
    {
        $sep = str_contains($url, '?') ? '&' : '?';
        $payloadUrl = $url;

        if ($ttlSeconds !== null) {
            $payloadUrl .= $sep . 'expires=' . (time() + $ttlSeconds);
            $sep = '&';
        }

        $signature = hash_hmac('sha256', $payloadUrl, $secret);
        return $payloadUrl . $sep . 'signature=' . $signature;
    }

    public static function verify(string $signedUrl, string $secret): bool
    {
        $parts = parse_url($signedUrl);
        if (!is_array($parts) || !isset($parts['query'])) {
            return false;
        }

        parse_str($parts['query'], $query);
        $sig = $query['signature'] ?? null;
        if (!is_string($sig) || $sig === '') {
            return false;
        }

        if (isset($query['expires']) && time() > (int) $query['expires']) {
            return false;
        }

        unset($query['signature']);
        $base = ($parts['scheme'] ?? '') !== '' ? "{$parts['scheme']}://{$parts['host']}" : '';
        if (isset($parts['port'])) {
            $base .= ':' . $parts['port'];
        }
        $base .= $parts['path'] ?? '';
        if ($query !== []) {
            $base .= '?' . http_build_query($query);
        }

        $expected = hash_hmac('sha256', $base, $secret);
        return hash_equals($expected, $sig);
    }
}
