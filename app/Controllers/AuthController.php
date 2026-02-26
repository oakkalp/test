<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\RateLimiter;
use App\Core\Security;
use App\Models\User;

final class AuthController extends Controller
{
    public function register(): void
    {
        if (!$this->requireCsrf()) {
            return;
        }

        $name = Security::sanitizeString((string) $this->input('name', ''));
        $email = filter_var((string) $this->input('email', ''), FILTER_VALIDATE_EMAIL);
        $password = (string) $this->input('password', '');

        if ($name === '' || !$email || mb_strlen($password) < 6) {
            $this->json(['ok' => false, 'message' => 'Invalid registration payload'], 422);
            return;
        }

        $userModel = new User();
        if ($userModel->findByEmail($email) !== null) {
            $this->json(['ok' => false, 'message' => 'Email already registered'], 422);
            return;
        }

        $id = $userModel->create($name, $email, $password);

        $_SESSION['user'] = [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'role' => 'user',
        ];

        $this->json(['ok' => true, 'user' => $_SESSION['user']], 201);
    }

    public function login(): void
    {
        if (!$this->requireCsrf()) {
            return;
        }

        $email = filter_var((string) $this->input('email', ''), FILTER_VALIDATE_EMAIL);
        $password = (string) $this->input('password', '');
        $key = ($email ?: 'unknown') . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli');

        if (RateLimiter::tooManyAttempts($key, 5, 900)) {
            $this->json(['ok' => false, 'message' => 'Too many attempts. Please try later.'], 429);
            return;
        }

        if (!$email || $password === '') {
            RateLimiter::hit($key);
            $this->json(['ok' => false, 'message' => 'Invalid login payload'], 422);
            return;
        }

        $user = (new User())->findByEmail($email);
        if ($user === null || !password_verify($password, (string) $user['password'])) {
            RateLimiter::hit($key);
            $this->json(['ok' => false, 'message' => 'Invalid credentials'], 401);
            return;
        }

        if (($user['status'] ?? 'active') !== 'active') {
            $this->json(['ok' => false, 'message' => 'Account is not active'], 403);
            return;
        }

        RateLimiter::clear($key);
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ];

        $this->json(['ok' => true, 'user' => $_SESSION['user']]);
    }

    public function logout(): void
    {
        if (!$this->requireCsrf()) {
            return;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
        $this->json(['ok' => true, 'message' => 'Logged out']);
    }
}
