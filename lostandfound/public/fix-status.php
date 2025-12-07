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
use App\Models\Item;

header('Content-Type: application/json');

// Ensure all items have a valid status
$pdo = Database::get();
$pdo->exec("UPDATE items SET status='pending' WHERE status IS NULL OR status=''");

// Test the query for user 1
$items = Item::query(['reporter_id' => 1]);

echo json_encode([
    'success' => true,
    'message' => 'Status updated for all items',
    'items_for_user_1' => $items,
    'count' => count($items)
]);

?>
