<?php

declare(strict_types=1);

namespace App\Middlewares;

final class AuthMiddleware
{
    public static function check(): bool
    {
        return isset($_SESSION['user']['id']) && (int) $_SESSION['user']['id'] > 0;
    }
}
