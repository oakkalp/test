<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Security;
use App\Middlewares\CsrfMiddleware;

if (!function_exists('app_bootstrap')) {
    function app_bootstrap(bool $startSession = true): void
    {
        static $booted = false;

        if ($booted) {
            return;
        }

        spl_autoload_register(static function (string $class): void {
            $prefix = 'App\\';
            $baseDir = __DIR__ . '/';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

            if (file_exists($file)) {
                require $file;
            }
        });

        Env::load(dirname(__DIR__) . '/.env');
        date_default_timezone_set((string) Env::get('DEFAULT_TIMEZONE', 'Europe/Istanbul'));

        if ($startSession && session_status() === PHP_SESSION_NONE) {
            session_name((string) Env::get('SESSION_NAME', 'ai_social_session'));
            ini_set('session.gc_maxlifetime', (string) (((int) Env::get('SESSION_LIFETIME', 120)) * 60));
            session_start();
        }

        if ($startSession) {
            CsrfMiddleware::ensureToken();
            Security::ensureSessionSecurity();
        }

        $booted = true;
    }
}
