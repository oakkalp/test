<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public static function tooManyAttempts(string $key, int $maxAttempts = 5, int $windowSeconds = 900): bool
    {
        $db = Database::connection();

        $cleanup = $db->prepare('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL :window SECOND)');
        $cleanup->bindValue(':window', $windowSeconds, \PDO::PARAM_INT);
        $cleanup->execute();

        $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE attempt_key = :attempt_key AND attempted_at >= DATE_SUB(NOW(), INTERVAL :window SECOND)');
        $stmt->bindValue(':attempt_key', $key);
        $stmt->bindValue(':window', $windowSeconds, \PDO::PARAM_INT);
        $stmt->execute();

        return ((int) $stmt->fetchColumn()) >= $maxAttempts;
    }

    public static function hit(string $key): void
    {
        $db = Database::connection();
        $stmt = $db->prepare('INSERT INTO login_attempts (attempt_key, attempted_at) VALUES (:attempt_key, NOW())');
        $stmt->execute(['attempt_key' => $key]);
    }

    public static function clear(string $key): void
    {
        $db = Database::connection();
        $stmt = $db->prepare('DELETE FROM login_attempts WHERE attempt_key = :attempt_key');
        $stmt->execute(['attempt_key' => $key]);
    }
}
