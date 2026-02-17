<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(string $name, string $email, string $password, string $role = 'user'): int
    {
        $stmt = $this->db->prepare('INSERT INTO users (name, email, password, role, status, created_at, updated_at) VALUES (:name, :email, :password, :role, "active", NOW(), NOW())');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function aiUsage(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT ai_usage FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);

        return (int) ($stmt->fetchColumn() ?: 0);
    }
}
