<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AiController;
use App\Controllers\AuthController;
use App\Controllers\HealthController;
use App\Controllers\UploadController;
use App\Core\Env;
use App\Core\Response;
use App\Core\Router;

require __DIR__ . '/../app/bootstrap.php';
app_bootstrap(true);

set_exception_handler(static function (Throwable $throwable): void {
    $debug = filter_var(Env::get('APP_DEBUG', false), FILTER_VALIDATE_BOOL);
    Response::error(
        'Unhandled application exception',
        500,
        $debug ? ['exception' => $throwable->getMessage()] : []
    );
});

$router = new Router();
$router->get('/', static fn() => print 'AI Social SaaS API is running');
$router->get('/health', [HealthController::class, 'check']);
$router->get('/api/csrf-token', static function (): void {
    Response::json(['ok' => true, 'token_name' => Env::get('CSRF_TOKEN_NAME', '_token'), 'token' => $_SESSION['csrf_token'] ?? null]);
});

$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);
$router->post('/api/ai/queue', [AiController::class, 'queue']);
$router->post('/api/upload/photos', [UploadController::class, 'uploadPhotos']);
$router->get('/api/admin/users', [AdminController::class, 'users']);
$router->post('/api/admin/user/status', [AdminController::class, 'updateUserStatus']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$router->dispatch($method, $path);
