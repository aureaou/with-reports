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

$pdo = Database::get();

// Get database info
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM items");
$stmt->execute();
$itemCount = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users");
$stmt->execute();
$userCount = $stmt->fetch()['count'];

// Get all items
$stmt = $pdo->prepare("SELECT id, title, status, reporter_id FROM items");
$stmt->execute();
$allItems = $stmt->fetchAll(\PDO::FETCH_ASSOC);

// Test query for user 1
$items1 = Item::query(['reporter_id' => '1']);

// Test raw SQL
$stmt = $pdo->prepare("SELECT id, title, status, reporter_id FROM items WHERE reporter_id=1");
$stmt->execute();
$rawResult = $stmt->fetchAll(\PDO::FETCH_ASSOC);

echo json_encode([
    'database_status' => [
        'total_items' => $itemCount,
        'total_users' => $userCount
    ],
    'all_items' => $allItems,
    'item_query_result' => $items1,
    'raw_sql_result' => $rawResult,
    'debug_info' => [
        'test_user_id' => 1,
        'items_found_by_query' => count($items1),
        'items_found_by_raw_sql' => count($rawResult)
    ]
], JSON_PRETTY_PRINT);
?>
