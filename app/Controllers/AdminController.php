<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Security;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\RoleMiddleware;

final class AdminController extends Controller
{
    public function users(): void
    {
        if (!AuthMiddleware::check()) {
            $this->json(['ok' => false, 'message' => 'Unauthorized'], 401);
            return;
        }

        if (!RoleMiddleware::hasRole(['super_admin', 'admin'])) {
            $this->json(['ok' => false, 'message' => 'Forbidden'], 403);
            return;
        }

        $db = Database::connection();
        $stmt = $db->query('SELECT id, name, email, role, status, ai_usage, created_at FROM users ORDER BY id DESC LIMIT 200');
        $this->json(['ok' => true, 'users' => $stmt->fetchAll()]);
    }

    public function updateUserStatus(): void
    {
        if (!$this->requireCsrf()) {
            return;
        }

        if (!AuthMiddleware::check()) {
            $this->json(['ok' => false, 'message' => 'Unauthorized'], 401);
            return;
        }

        if (!RoleMiddleware::hasRole(['super_admin', 'admin'])) {
            $this->json(['ok' => false, 'message' => 'Forbidden'], 403);
            return;
        }

        $userId = (int) $this->input('user_id', 0);
        $status = Security::sanitizeString((string) $this->input('status', ''));
        if ($userId <= 0 || !in_array($status, ['active', 'passive', 'banned'], true)) {
            $this->json(['ok' => false, 'message' => 'Invalid payload'], 422);
            return;
        }

        $db = Database::connection();
        $stmt = $db->prepare('UPDATE users SET status = :status, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $userId]);

        $this->json(['ok' => true]);
    }
}
