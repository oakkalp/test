<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;

final class LimitService
{
    public function canUseAi(int $userId): bool
    {
        $subscriptionModel = new Subscription();
        $userModel = new User();

        $plan = $subscriptionModel->activeUserPlan($userId);
        if ($plan === null) {
            return false;
        }

        $usage = $userModel->aiUsage($userId);

        return $usage < (int) $plan['ai_limit'];
    }
}
