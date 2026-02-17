<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class AiServiceAccount extends Model
{
    public function availableAccounts(): array
    {
        $sql = 'SELECT asa.*
                FROM ai_service_accounts asa
                INNER JOIN ai_services a ON a.id = asa.service_id
                WHERE a.status = 1
                  AND asa.status = 1
                  AND asa.credit_balance > 0
                  AND asa.used_today < asa.daily_limit
                ORDER BY asa.priority ASC, asa.id ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function consumeCredit(int $accountId, int $amount = 1): void
    {
        $stmt = $this->db->prepare('UPDATE ai_service_accounts SET credit_balance = GREATEST(credit_balance - :amount, 0), used_today = used_today + :amount WHERE id = :id');
        $stmt->execute(['amount' => $amount, 'id' => $accountId]);
    }
}
