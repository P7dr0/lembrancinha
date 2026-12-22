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
$auth = new App\Auth($pdo);
$limiter = new App\RateLimiter($pdo);
$turnstile = new App\TurnstileVerifier($config);
$repo = new App\GiftRepository($pdo);
$uploads = new App\UploadService($config);

$homeController = new App\Controllers\HomeController($repo, $auth, $config);
$authController = new App\Controllers\AuthController($auth, $repo, $limiter, $turnstile);
$dashboardController = new App\Controllers\DashboardController($auth, $repo);
$createController = new App\Controllers\CreateController($repo, $uploads, $auth, $limiter, $turnstile, $config);
$giftController = new App\Controllers\GiftController($repo, $auth, $config);

$router = new App\Router();

// Public pages
$router->get('/', static fn() => $homeController->index());
$router->get('/criar', static fn() => $createController->showWizard());
$router->get('/editar/{slug}', static fn(array $p) => $createController->showEdit($p['slug']));
$router->get('/p/{slug}', static fn(array $p) => $giftController->show($p['slug']));
$router->get('/pronto/{slug}', static fn(array $p) => $giftController->ready($p['slug']));

// Auth & creator dashboard
$router->get('/entrar', static fn() => $authController->showLogin());
$router->post('/entrar', static fn() => $authController->login());
$router->get('/cadastrar', static fn() => $authController->showRegister());
$router->post('/cadastrar', static fn() => $authController->register());
$router->post('/sair', static fn() => $authController->logout());
$router->get('/meus-presentes', static fn() => $dashboardController->index());

// Local uploaded image delivery
$router->get('/uploads/{subDir}/{filename}', static fn(array $p) => $uploads->serveUpload($p['subDir'], $p['filename']));

// API endpoints
$router->post('/api/upload', static fn() => $createController->uploadPhoto());
$router->post('/api/gifts', static fn() => $createController->storeGift());
$router->post('/api/gifts/{slug}', static fn(array $p) => $createController->updateGift($p['slug']));
$router->post('/api/gifts/{slug}/delete', static fn(array $p) => $createController->deleteGift($p['slug']));

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
