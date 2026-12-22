<?php

declare(strict_types=1);

// Simple PSR-4 autoloader for App\ namespace (zero Composer dependency required!)
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$config = require __DIR__ . '/../config/config.php';

App\Security::startSession();

$pdo = App\Database::connect($config);
$repo = new App\GiftRepository($pdo);
$uploads = new App\UploadService($config);

$homeController = new App\Controllers\HomeController($repo, $config);
$createController = new App\Controllers\CreateController($repo, $uploads, $config);
$giftController = new App\Controllers\GiftController($repo, $config);

$router = new App\Router();

// Public pages
$router->get('/', static fn() => $homeController->index());
$router->get('/criar', static fn() => $createController->showWizard());
$router->get('/p/{slug}', static fn(array $p) => $giftController->show($p['slug']));
$router->get('/pronto/{slug}', static fn(array $p) => $giftController->ready($p['slug']));

// Uploaded image delivery
$router->get('/uploads/{subDir}/{filename}', static fn(array $p) => $uploads->serveUpload($p['subDir'], $p['filename']));

// API endpoints
$router->post('/api/upload', static fn() => $createController->uploadPhoto());
$router->post('/api/gifts', static fn() => $createController->storeGift());

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
