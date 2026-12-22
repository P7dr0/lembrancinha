<?php

declare(strict_types=1);

namespace App\Storage;

interface StorageInterface
{
    /**
     * Stores binary contents under the given relative key (e.g. "2026-12/abc123.webp")
     * and returns the public URL to access the file.
     */
    public function put(string $key, string $contents, string $mimeType): string;

    /**
     * Deletes a previously stored object by its public URL (best-effort).
     */
    public function deleteByUrl(string $url): void;

    /**
     * Validates whether a given URL belongs to this storage driver.
     */
    public function isValidUrl(string $url): bool;
}
