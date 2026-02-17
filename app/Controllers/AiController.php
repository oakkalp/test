<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\LimitService;

final class AiController extends Controller
{
    public function queue(): void
    {
        if (!$this->requireCsrf()) {
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId === 0) {
            $this->json(['ok' => false, 'message' => 'Unauthorized'], 401);
            return;
        }

        $limitService = new LimitService();
        if (!$limitService->canUseAi($userId)) {
            $this->json(['ok' => false, 'message' => 'AI limit reached or no active subscription'], 422);
            return;
        }

        $imagePath = (string) $this->input('image_path', '');
        if ($imagePath === '') {
            $this->json(['ok' => false, 'message' => 'image_path required'], 422);
            return;
        }

        $db = Database::connection();
        $stmt = $db->prepare('INSERT INTO ai_tasks (user_id, image_path, status, created_at, updated_at) VALUES (:user_id, :image_path, "queued", NOW(), NOW())');
        $stmt->execute(['user_id' => $userId, 'image_path' => $imagePath]);

        $this->json(['ok' => true, 'task_id' => (int) $db->lastInsertId()]);
    }
}
