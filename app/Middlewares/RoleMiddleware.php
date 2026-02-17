<?php

declare(strict_types=1);

namespace App\Middlewares;

final class RoleMiddleware
{
    public static function require(array $roles): void
    {
        $role = $_SESSION['user']['role'] ?? null;
        if (!in_array($role, $roles, true)) {
            http_response_code(403);
            echo 'Forbidden';
            exit;
        }
    }
}
