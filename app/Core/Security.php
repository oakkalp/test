<?php

declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function sanitizeString(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }

    public static function ensureSessionSecurity(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        if (!isset($_SESSION['_regen_at'])) {
            session_regenerate_id(true);
            $_SESSION['_regen_at'] = time();
            return;
        }

        if ((time() - (int) $_SESSION['_regen_at']) > 900) {
            session_regenerate_id(true);
            $_SESSION['_regen_at'] = time();
        }
    }
}
