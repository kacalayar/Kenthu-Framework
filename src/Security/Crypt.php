<?php

declare(strict_types=1);

namespace Kenthu\Security;

use RuntimeException;

/**
 * Authenticated encryption using AES-256-GCM (native OpenSSL).
 */
final class Crypt
{
    private const CIPHER = 'aes-256-gcm';

    public static function encrypt(string $plaintext, string $secret): string
    {
        if ($secret === '') {
            throw new RuntimeException('Encryption key cannot be empty.');
        }

        $key = hash('sha256', $secret, true);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }

        return base64_encode(json_encode([
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'data' => base64_encode($ciphertext),
        ], JSON_THROW_ON_ERROR));
    }

    public static function decrypt(string $payload, string $secret): string
    {
        if ($secret === '') {
            throw new RuntimeException('Encryption key cannot be empty.');
        }

        $decoded = json_decode((string) base64_decode($payload, true), true);
        if (!is_array($decoded) || !isset($decoded['iv'], $decoded['tag'], $decoded['data'])) {
            throw new RuntimeException('Invalid encrypted payload.');
        }

        $iv = base64_decode((string) $decoded['iv'], true);
        $tag = base64_decode((string) $decoded['tag'], true);
        $data = base64_decode((string) $decoded['data'], true);

        if ($iv === false || $tag === false || $data === false) {
            throw new RuntimeException('Corrupted encrypted payload.');
        }

        $key = hash('sha256', $secret, true);
        $plain = openssl_decrypt($data, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plain === false) {
            throw new RuntimeException('Decryption failed or payload tampered.');
        }

        return $plain;
    }
}
