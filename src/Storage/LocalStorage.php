<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

final class LocalStorage implements StorageInterface
{
    public function __construct(private readonly string $baseDir) {}

    public function put(string $key, string $contents, string $mimeType): string
    {
        $targetPath = rtrim($this->baseDir, '/') . '/' . ltrim($key, '/');
        $dir = dirname($targetPath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Não foi possível criar diretório de upload.');
        }

        if (file_put_contents($targetPath, $contents) === false) {
            throw new RuntimeException('Falha ao salvar a imagem no servidor.');
        }

        return '/uploads/' . ltrim($key, '/');
    }

    public function deleteByUrl(string $url): void
    {
        if (!str_starts_with($url, '/uploads/')) {
            return;
        }
        $relative = substr($url, strlen('/uploads/'));
        if (!preg_match('#^\d{4}-\d{2}/[a-f0-9]{24}\.(webp|jpg|png)$#', $relative)) {
            return;
        }
        $fullPath = rtrim($this->baseDir, '/') . '/' . $relative;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function isValidUrl(string $url): bool
    {
        return str_starts_with($url, '/uploads/');
    }
}
