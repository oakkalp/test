<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Subscription extends Model
{
    public function activeUserPlan(int $userId): ?array
    {
        $sql = 'SELECT s.*
                FROM user_subscriptions us
                INNER JOIN subscriptions s ON s.id = us.subscription_id
                WHERE us.user_id = :user_id
                  AND us.status = "active"
                  AND CURDATE() BETWEEN us.start_date AND us.end_date
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $plan = $stmt->fetch();

        return $plan ?: null;
    }
}
