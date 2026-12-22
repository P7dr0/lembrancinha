<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

/**
 * Pure-PHP Cloudflare R2 storage driver using AWS Signature Version 4 (zero Composer dependencies).
 */
final class R2Storage implements StorageInterface
{
    private readonly string $endpointHost;

    public function __construct(
        private readonly string $accountId,
        private readonly string $accessKeyId,
        private readonly string $secretAccessKey,
        private readonly string $bucket,
        private readonly string $publicUrl
    ) {
        if ($accountId === '' || $accessKeyId === '' || $secretAccessKey === '' || $bucket === '' || $publicUrl === '') {
            throw new RuntimeException('Configuração do Cloudflare R2 incompleta. Verifique as variáveis R2_*.');
        }
        $this->endpointHost = "{$accountId}.r2.cloudflarestorage.com";
    }

    public function put(string $key, string $contents, string $mimeType): string
    {
        $cleanKey = ltrim($key, '/');
        $status = $this->signedRequest('PUT', $cleanKey, $contents, [
            'content-type' => $mimeType,
            'cache-control' => 'public, max-age=31536000, immutable',
        ]);

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("Falha ao enviar imagem para o Cloudflare R2 (HTTP {$status}).");
        }

        return rtrim($this->publicUrl, '/') . '/' . $cleanKey;
    }

    public function deleteByUrl(string $url): void
    {
        $prefix = rtrim($this->publicUrl, '/') . '/';
        if (!str_starts_with($url, $prefix)) {
            return;
        }
        $key = substr($url, strlen($prefix));
        if ($key === '' || str_contains($key, '..')) {
            return;
        }
        $this->signedRequest('DELETE', $key, '');
    }

    public function isValidUrl(string $url): bool
    {
        return str_starts_with($url, rtrim($this->publicUrl, '/') . '/');
    }

    /**
     * @param array<string, string> $extraHeaders
     */
    private function signedRequest(string $method, string $key, string $payload, array $extraHeaders = []): int
    {
        $region = 'auto';
        $service = 's3';
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $payload);

        $canonicalUri = '/' . rawurlencode($this->bucket) . '/' . implode('/', array_map('rawurlencode', explode('/', $key)));

        $headers = array_merge([
            'host' => $this->endpointHost,
            'x-amz-content-sha256' => $payloadHash,
            'x-amz-date' => $amzDate,
        ], $extraHeaders);
        ksort($headers);

        $canonicalHeaders = '';
        foreach ($headers as $k => $v) {
            $canonicalHeaders .= strtolower($k) . ':' . trim($v) . "\n";
        }
        $signedHeaders = implode(';', array_keys($headers));

        $canonicalRequest = implode("\n", [
            $method,
            $canonicalUri,
            '',
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $this->secretAccessKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $authHeader = sprintf(
            'AWS4-HMAC-SHA256 Credential=%s/%s, SignedHeaders=%s, Signature=%s',
            $this->accessKeyId,
            $credentialScope,
            $signedHeaders,
            $signature
        );

        $httpHeaders = ["Authorization: {$authHeader}"];
        foreach ($headers as $k => $v) {
            if ($k === 'host') {
                continue;
            }
            $httpHeaders[] = "{$k}: {$v}";
        }

        $url = 'https://' . $this->endpointHost . $canonicalUri;

        $ctx = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $httpHeaders) . "\r\n",
                'content' => $payload,
                'ignore_errors' => true,
                'timeout' => 15,
            ],
        ]);

        @file_get_contents($url, false, $ctx);
        $statusLine = $http_response_header[0] ?? 'HTTP/1.1 500';
        if (preg_match('/\s(\d{3})\s/', $statusLine, $m)) {
            return (int) $m[1];
        }
        return 500;
    }
}
