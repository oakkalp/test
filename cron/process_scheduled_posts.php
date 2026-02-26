<?php

declare(strict_types=1);

use App\Core\Database;

require __DIR__ . '/../app/bootstrap.php';
app_bootstrap(false);

$db = Database::connection();

$stmt = $db->prepare('SELECT * FROM scheduled_posts WHERE status = "pending" AND scheduled_at <= NOW() LIMIT 30');
$stmt->execute();
$posts = $stmt->fetchAll();

foreach ($posts as $post) {
    $update = $db->prepare('UPDATE scheduled_posts SET status = "posted", updated_at = NOW() WHERE id = :id');
    $update->execute(['id' => $post['id']]);
}

echo sprintf("Processed %d scheduled post(s).\n", count($posts));
