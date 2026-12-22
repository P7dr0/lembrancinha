<?php

declare(strict_types=1);

// Router script for PHP built-in development server:
// php -S 0.0.0.0:8080 -t public public/router.php

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$staticFile = __DIR__ . $uri;

if ($uri !== '/' && is_file($staticFile)) {
    return false;
}

require __DIR__ . '/index.php';
