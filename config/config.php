<?php

declare(strict_types=1);

$config = [
    'app_name' => 'Lembrancinha',
    'app_tagline' => 'Presentes digitais gratuitos que emocionam',
    'base_url' => rtrim((string) (getenv('APP_URL') ?: ''), '/'),

    // Database: 'sqlite' (zero-config local/dev) or 'mysql' (shared hosting / VPS)
    'db' => [
        'driver' => getenv('DB_DRIVER') ?: 'sqlite',
        'sqlite_path' => __DIR__ . '/../storage/database/lembrancinha.sqlite',
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_DATABASE') ?: 'lembrancinha',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
    ],

    // Storage driver: 'local' or 'r2' (Cloudflare R2 S3-compatible, zero egress)
    'storage' => [
        'driver' => getenv('STORAGE_DRIVER') ?: 'local',
        'local_dir' => __DIR__ . '/../storage/uploads',
        'r2' => [
            'account_id' => (string) (getenv('R2_ACCOUNT_ID') ?: ''),
            'access_key_id' => (string) (getenv('R2_ACCESS_KEY_ID') ?: ''),
            'secret_access_key' => (string) (getenv('R2_SECRET_ACCESS_KEY') ?: ''),
            'bucket' => (string) (getenv('R2_BUCKET') ?: ''),
            'public_url' => rtrim((string) (getenv('R2_PUBLIC_URL') ?: ''), '/'),
        ],
    ],

    // Upload limits (client already compresses to WebP ~100KB)
    'uploads' => [
        'dir' => __DIR__ . '/../storage/uploads',
        'max_photos_per_gift' => 15,
        'max_file_bytes' => 2 * 1024 * 1024, // 2 MB server safety cap
        'allowed_mimes' => ['image/webp', 'image/jpeg', 'image/png'],
    ],

    // Optional Cloudflare Turnstile anti-bot (free)
    'turnstile' => [
        'site_key' => (string) (getenv('TURNSTILE_SITE_KEY') ?: ''),
        'secret_key' => (string) (getenv('TURNSTILE_SECRET_KEY') ?: ''),
    ],

    // Optional Google AdSense client ID (left empty until configured; NEVER shown inside /p/{slug})
    'ads' => [
        'enabled' => (bool) (getenv('ADS_ENABLED') ?: false),
        'client_id' => (string) (getenv('ADSENSE_CLIENT_ID') ?: ''),
    ],
];

$localConfigFile = __DIR__ . '/local.php';
if (is_file($localConfigFile)) {
    $local = require $localConfigFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

$config['base_url'] = rtrim((string) ($config['base_url'] ?? ''), '/');

return $config;
