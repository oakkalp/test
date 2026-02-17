<?php

declare(strict_types=1);

use App\Controllers\AiController;
use App\Controllers\AuthController;
use App\Controllers\UploadController;
use App\Core\Env;
use App\Core\Router;

require __DIR__ . '/../app/bootstrap.php';
app_bootstrap(true);

$router = new Router();
$router->get('/', static fn() => print 'AI Social SaaS API is running');
$router->get('/api/csrf-token', static function (): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'token_name' => Env::get('CSRF_TOKEN_NAME', '_token'), 'token' => $_SESSION['csrf_token'] ?? null]);
});

$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);
$router->post('/api/ai/queue', [AiController::class, 'queue']);
$router->post('/api/upload/photos', [UploadController::class, 'uploadPhotos']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$router->dispatch($method, $path);
