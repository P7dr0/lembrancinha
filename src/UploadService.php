<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class UploadService
{
    public function __construct(private readonly array $config) {}

    /**
     * Saves an uploaded image (already WebP-compressed in browser) safely to local storage.
     * Returns the public URL path (/uploads/YYYY-MM/filename.ext).
     */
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

        $subDir = gmdate('Y-m');
        $targetDir = rtrim((string) $this->config['uploads']['dir'], '/') . '/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Não foi possível criar diretório de upload.');
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $ext;
        $targetPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            // Fallback for non-SAPI / test environments
            if (!rename($tmpPath, $targetPath)) {
                throw new RuntimeException('Falha ao salvar a imagem no servidor.');
            }
        }

        return '/uploads/' . $subDir . '/' . $filename;
    }

    public function serveUpload(string $subDir, string $filename): void
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $subDir) || !preg_match('/^[a-f0-9]{24}\.(webp|jpg|png)$/', $filename)) {
            http_response_code(404);
            exit;
        }

        $fullPath = rtrim((string) $this->config['uploads']['dir'], '/') . '/' . $subDir . '/' . $filename;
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
