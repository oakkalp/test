<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AiServiceAccount;
use Throwable;

final class AiOrchestratorService
{
    public function processTask(int $taskId, int $userId, callable $executor): array
    {
        $accounts = (new AiServiceAccount())->availableAccounts();

        foreach ($accounts as $account) {
            try {
                $result = $executor($account);

                (new AiServiceAccount())->consumeCredit((int) $account['id']);
                $this->incrementUserUsage($userId);
                $this->markTask($taskId, 'completed', (int) $account['id'], $result);

                return ['ok' => true, 'account_id' => (int) $account['id'], 'result' => $result];
            } catch (Throwable $throwable) {
                $this->markTask(
                    $taskId,
                    'retrying',
                    (int) $account['id'],
                    ['error' => $throwable->getMessage(), 'account_id' => $account['id']],
                    true
                );
                continue;
            }
        }

        $this->markTask($taskId, 'failed', null, ['error' => 'No available provider'], true);
        return ['ok' => false, 'message' => 'No available provider'];
    }

    private function markTask(int $taskId, string $status, ?int $accountId, array $payload = [], bool $incrementRetry = false): void
    {
        $db = Database::connection();
        $sql = 'UPDATE ai_tasks SET status = :status, account_id = :account_id, response_payload = :payload, updated_at = NOW()';
        if ($incrementRetry) {
            $sql .= ', retry_count = retry_count + 1';
        }
        $sql .= ' WHERE id = :id';

        $stmt = $db->prepare($sql);
        $stmt->execute([
            'status' => $status,
            'account_id' => $accountId,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'id' => $taskId,
        ]);
    }

    private function incrementUserUsage(int $userId): void
    {
        $db = Database::connection();
        $stmt = $db->prepare('UPDATE users SET ai_usage = ai_usage + 1 WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
