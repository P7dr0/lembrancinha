<?php

declare(strict_types=1);

namespace App;

final class TurnstileVerifier
{
    public function __construct(private readonly array $config) {}

    public function isEnabled(): bool
    {
        return !empty($this->config['turnstile']['site_key'])
            && !empty($this->config['turnstile']['secret_key']);
    }

    public function siteKey(): string
    {
        return (string) ($this->config['turnstile']['site_key'] ?? '');
    }

    public function verify(?string $token): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }
        if (!is_string($token) || trim($token) === '') {
            return false;
        }

        $secret = (string) $this->config['turnstile']['secret_key'];
        $payload = http_build_query([
            'secret' => $secret,
            'response' => trim($token),
            'remoteip' => RateLimiter::clientIp(),
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 5,
            ],
        ]);

        $raw = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
        if ($raw === false) {
            return false;
        }

        $data = json_decode($raw, true);
        return is_array($data) && !empty($data['success']);
    }
}
