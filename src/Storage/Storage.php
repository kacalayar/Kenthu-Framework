<?php

declare(strict_types=1);

namespace Kenthu\Storage;

use RuntimeException;

/**
 * Path-traversal-safe local file storage & upload helper.
 */
final class Storage
{
    public function __construct(private readonly string $root)
    {
        if (!is_dir($this->root)) {
            mkdir($this->root, 0775, true);
        }
    }

    public function put(string $relativePath, string $contents): string
    {
        $full = $this->resolveSafePath($relativePath);
        $dir = dirname($full);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($full, $contents, LOCK_EX);
        return $relativePath;
    }

    public function get(string $relativePath): ?string
    {
        $full = $this->resolveSafePath($relativePath);
        if (!is_file($full)) {
            return null;
        }
        $data = file_get_contents($full);
        return $data === false ? null : $data;
    }

    public function exists(string $relativePath): bool
    {
        return is_file($this->resolveSafePath($relativePath));
    }

    public function delete(string $relativePath): bool
    {
        $full = $this->resolveSafePath($relativePath);
        return is_file($full) ? @unlink($full) : false;
    }

    /**
     * Validate and store an uploaded file entry from $_FILES.
     *
     * @param array{name?: string, tmp_name?: string, size?: int, error?: int} $file
     * @param list<string> $allowedExtensions
     */
    public function saveUpload(array $file, string $subDir = 'uploads', int $maxBytes = 5_242_880, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'txt']): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !isset($file['tmp_name'])) {
            throw new RuntimeException('File upload failed.');
        }

        if (($file['size'] ?? 0) > $maxBytes) {
            throw new RuntimeException('Uploaded file exceeds maximum allowed size.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            throw new RuntimeException("Disallowed file extension [.{$ext}].");
        }

        $safeName = trim($subDir, '/\\') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        $full = $this->resolveSafePath($safeName);
        if (!is_dir(dirname($full))) {
            mkdir(dirname($full), 0775, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $full)) {
            throw new RuntimeException('Failed to move uploaded file.');
        }

        return $safeName;
    }

    private function resolveSafePath(string $relativePath): string
    {
        $clean = str_replace('\\', '/', $relativePath);
        if ($clean === '' || str_starts_with($clean, '/') || str_contains($clean, '..') || str_contains($clean, "\0")) {
            throw new RuntimeException("Invalid storage path [{$relativePath}].");
        }

        return rtrim($this->root, '/\\') . '/' . $clean;
    }
}
