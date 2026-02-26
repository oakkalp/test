<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Env;
use App\Services\UploadService;
use RuntimeException;

final class UploadController extends Controller
{
    public function uploadPhotos(): void
    {
        if (!$this->requireCsrf()) {
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId === 0) {
            $this->json(['ok' => false, 'message' => 'Unauthorized'], 401);
            return;
        }

        $maxFiles = (int) Env::get('UPLOAD_MAX_FILES', 10);

        try {
            $files = $_FILES['photos'] ?? [];
            $paths = (new UploadService())->uploadMany($files, $maxFiles);
            $this->persistUploads($userId, $paths);
            $this->json(['ok' => true, 'files' => $paths]);
        } catch (RuntimeException $exception) {
            $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    private function persistUploads(int $userId, array $paths): void
    {
        $db = Database::connection();
        $stmt = $db->prepare('INSERT INTO media_uploads (user_id, path, mime_type, created_at) VALUES (:user_id, :path, :mime_type, NOW())');

        foreach ($paths as $path) {
            $stmt->execute([
                'user_id' => $userId,
                'path' => $path,
                'mime_type' => 'image/webp',
            ]);
        }
    }
}
