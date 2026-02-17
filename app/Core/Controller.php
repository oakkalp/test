<?php

declare(strict_types=1);

namespace App\Core;

use App\Middlewares\CsrfMiddleware;

abstract class Controller
{
    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function requireCsrf(): bool
    {
        if (!CsrfMiddleware::validate()) {
            $this->json(['ok' => false, 'message' => 'Invalid CSRF token'], 419);
            return false;
        }

        return true;
    }
}
