<?php

declare(strict_types=1);

use App\Core\Database;
use App\Services\AiOrchestratorService;

require __DIR__ . '/../app/bootstrap.php';
app_bootstrap(false);

$db = Database::connection();
$stmt = $db->prepare('SELECT id, user_id FROM ai_tasks WHERE status IN ("queued","retrying") AND retry_count < 5 ORDER BY id ASC LIMIT 20');
$stmt->execute();
$tasks = $stmt->fetchAll();

$orchestrator = new AiOrchestratorService();
$processed = 0;

foreach ($tasks as $task) {
    $taskId = (int) $task['id'];
    $userId = (int) $task['user_id'];

    $orchestrator->processTask($taskId, $userId, static function (array $account): array {
        if ((int) $account['id'] % 5 === 0) {
            throw new RuntimeException('Simulated provider transient error');
        }

        return [
            'provider' => (int) $account['service_id'],
            'message' => 'AI enhancement completed',
        ];
    });

    $processed++;
}

echo sprintf("Processed %d AI task(s).\n", $processed);
