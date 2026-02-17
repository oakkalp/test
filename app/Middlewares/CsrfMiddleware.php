<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Env;

final class CsrfMiddleware
{
    public static function ensureToken(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function validate(): bool
    {
        $tokenName = (string) Env::get('CSRF_TOKEN_NAME', '_token');
        $requestToken = $_POST[$tokenName] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        return is_string($requestToken)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $requestToken);
    }
}
