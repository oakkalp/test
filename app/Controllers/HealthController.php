<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

final class HealthController extends Controller
{
    public function check(): void
    {
        try {
            $db = Database::connection();
            $db->query('SELECT 1');
            $this->json(['ok' => true, 'status' => 'up', 'database' => 'up']);
        } catch (\Throwable $throwable) {
            $this->json(['ok' => false, 'status' => 'degraded', 'database' => 'down', 'error' => $throwable->getMessage()], 503);
        }
    }
}
