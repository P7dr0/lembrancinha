<?php

declare(strict_types=1);

namespace App;

use App\Storage\LocalStorage;
use App\Storage\R2Storage;
use App\Storage\StorageInterface;
use RuntimeException;

final class UploadService
{
    private readonly StorageInterface $storage;

    public function __construct(private readonly array $config)
    {
        $driver = (string) ($config['storage']['driver'] ?? 'local');
        if ($driver === 'r2') {
            $r2 = $config['storage']['r2'];
            $this->storage = new R2Storage(
                (string) $r2['account_id'],
                (string) $r2['access_key_id'],
                (string) $r2['secret_access_key'],
                (string) $r2['bucket'],
                (string) $r2['public_url']
            );
        } else {
            $dir = (string) ($config['storage']['local_dir'] ?? $config['uploads']['dir']);
            $this->storage = new LocalStorage($dir);
        }
    }

    public function saveUploadedImage(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erro ao receber o arquivo de imagem.');
        }

        $maxBytes = (int) $this->config['uploads']['max_file_bytes'];
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            throw new RuntimeException('A imagem excede o limite permitido (2 MB).');
        }

        $tmpPath = (string) $file['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        $allowed = $this->config['uploads']['allowed_mimes'];
        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException('Formato de imagem inválido. Use WebP, JPG ou PNG.');
        }

        $ext = match ($mime) {
            'image/webp' => 'webp',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => throw new RuntimeException('Formato não suportado.'),
        };

        $contents = file_get_contents($tmpPath);
        if ($contents === false) {
            throw new RuntimeException('Não foi possível ler o arquivo enviado.');
        }

        $key = gmdate('Y-m') . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
        return $this->storage->put($key, $contents, $mime);
    }

    public function isAllowedPhotoUrl(string $url): bool
    {
        if (str_starts_with($url, '/assets/demo/')) {
            return true;
        }
        return $this->storage->isValidUrl($url);
    }

    public function deletePhotoByUrl(string $url): void
    {
        if (str_starts_with($url, '/assets/demo/')) {
            return;
        }
        $this->storage->deleteByUrl($url);
    }

    public function serveUpload(string $subDir, string $filename): void
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $subDir) || !preg_match('/^[a-f0-9]{24}\.(webp|jpg|png)$/', $filename)) {
            http_response_code(404);
            exit;
        }

        $dir = (string) ($this->config['storage']['local_dir'] ?? $this->config['uploads']['dir']);
        $fullPath = rtrim($dir, '/') . '/' . $subDir . '/' . $filename;
        if (!is_file($fullPath)) {
            http_response_code(404);
            exit;
        }

        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $mime = match ($ext) {
            'webp' => 'image/webp',
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };

        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Content-Length: ' . (string) filesize($fullPath));
        readfile($fullPath);
        exit;
    }
}
