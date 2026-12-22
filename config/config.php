<?php

declare(strict_types=1);

return [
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

    // Upload limits (client already compresses to WebP ~100KB)
    'uploads' => [
        'dir' => __DIR__ . '/../storage/uploads',
        'max_photos_per_gift' => 15,
        'max_file_bytes' => 2 * 1024 * 1024, // 2 MB server safety cap
        'allowed_mimes' => ['image/webp', 'image/jpeg', 'image/png'],
    ],

    // Optional Google AdSense client ID (left empty until configured; NEVER shown inside /p/{slug})
    'ads' => [
        'enabled' => (bool) (getenv('ADS_ENABLED') ?: false),
        'client_id' => (string) (getenv('ADSENSE_CLIENT_ID') ?: ''),
    ],
];
