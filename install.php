<?php

declare(strict_types=1);

use App\Core\Env;

require __DIR__ . '/app/bootstrap.php';
app_bootstrap(false);

$host = Env::get('DB_HOST', '127.0.0.1');
$port = Env::get('DB_PORT', '3306');
$dbName = Env::get('DB_NAME', 'ai_social_saas');
$user = Env::get('DB_USER', 'root');
$pass = Env::get('DB_PASS', '');

$pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", (string) $user, (string) $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$dbName}`");

$schema = [
    'CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM("super_admin","admin","super_authorized","user") NOT NULL DEFAULT "user",
        status ENUM("active","passive","banned") NOT NULL DEFAULT "active",
        ai_usage INT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_users_role_status (role, status)
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS ai_services (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS ai_service_accounts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        service_id INT UNSIGNED NOT NULL,
        api_key VARCHAR(255) NOT NULL,
        credit_balance INT UNSIGNED NOT NULL DEFAULT 0,
        used_today INT UNSIGNED NOT NULL DEFAULT 0,
        daily_limit INT UNSIGNED NOT NULL DEFAULT 100,
        priority INT UNSIGNED NOT NULL DEFAULT 1,
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (service_id) REFERENCES ai_services(id) ON DELETE CASCADE,
        INDEX idx_ai_account_status (status, priority)
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS subscriptions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        monthly_price DECIMAL(10,2) NOT NULL DEFAULT 0,
        yearly_price DECIMAL(10,2) NOT NULL DEFAULT 0,
        post_limit INT UNSIGNED NOT NULL DEFAULT 0,
        story_limit INT UNSIGNED NOT NULL DEFAULT 0,
        ai_limit INT UNSIGNED NOT NULL DEFAULT 0,
        status TINYINT(1) NOT NULL DEFAULT 1
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS user_subscriptions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        subscription_id INT UNSIGNED NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status ENUM("active","expired","cancelled") NOT NULL DEFAULT "active",
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
        INDEX idx_user_subscriptions_active (user_id, status)
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS ai_tasks (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        status ENUM("queued","retrying","completed","failed") NOT NULL DEFAULT "queued",
        retry_count INT UNSIGNED NOT NULL DEFAULT 0,
        account_id INT UNSIGNED NULL,
        response_payload JSON NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (account_id) REFERENCES ai_service_accounts(id) ON DELETE SET NULL,
        INDEX idx_ai_tasks_status_retry (status, retry_count)
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS media_uploads (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        path VARCHAR(255) NOT NULL,
        mime_type VARCHAR(100) NOT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS scheduled_posts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        caption TEXT NULL,
        hashtags TEXT NULL,
        scheduled_at DATETIME NOT NULL,
        type ENUM("post","story") NOT NULL DEFAULT "post",
        status ENUM("pending","posted","failed") NOT NULL DEFAULT "pending",
        retry_count INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_scheduled_posts_status_time (status, scheduled_at)
    ) ENGINE=InnoDB',

    'CREATE TABLE IF NOT EXISTS login_attempts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        attempt_key VARCHAR(255) NOT NULL,
        attempted_at DATETIME NOT NULL,
        INDEX idx_login_attempts_key_time (attempt_key, attempted_at)
    ) ENGINE=InnoDB',
];

foreach ($schema as $sql) {
    $pdo->exec($sql);
}

$passwordHash = password_hash('198585', PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, status) VALUES (:name, :email, :password, :role, :status)
    ON DUPLICATE KEY UPDATE password = VALUES(password), role = VALUES(role), status = VALUES(status)');
$stmt->execute([
    'name' => 'Root Super Admin',
    'email' => 'root@system.com',
    'password' => $passwordHash,
    'role' => 'super_admin',
    'status' => 'active',
]);

$pdo->exec('INSERT IGNORE INTO subscriptions (id, name, monthly_price, yearly_price, post_limit, story_limit, ai_limit, status)
            VALUES (1, "Starter", 299.00, 2999.00, 60, 30, 120, 1)');

$pdo->exec('INSERT IGNORE INTO ai_services (id, name, status) VALUES (1, "openai", 1), (2, "gemini", 1)');

echo "Installation completed. Root user: root@system.com / 198585\n";
