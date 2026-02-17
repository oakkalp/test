<?php

declare(strict_types=1);

namespace App\Middlewares;

final class RoleMiddleware
{
    public static function hasRole(array $roles): bool
    {
        $role = $_SESSION['user']['role'] ?? null;

        return is_string($role) && in_array($role, $roles, true);
    }
}
