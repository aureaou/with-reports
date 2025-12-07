<?php
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base = __DIR__ . '/../src/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $rel = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    $file = $base . $rel;
    if (file_exists($file)) require $file;
});

use App\Database;

header('Content-Type: application/json');

$pdo = Database::get();

// Get the first user
$user = $pdo->query("SELECT id FROM users LIMIT 1")->fetch(\PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['error' => 'No users found']);
    exit;
}

$user_id = $user['id'];

// Update all items with NULL reporter_id to have the first user's id
$stmt = $pdo->prepare("UPDATE items SET reporter_id = ? WHERE reporter_id IS NULL OR reporter_id = 0");
$stmt->execute([$user_id]);

echo json_encode([
    'success' => true,
    'message' => 'Updated items',
    'user_id' => $user_id,
    'rows_affected' => $pdo->query("SELECT COUNT(*) FROM items WHERE reporter_id = $user_id")->fetch(\PDO::FETCH_COLUMN)
]);

?>
