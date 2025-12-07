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

// Get all items
echo "<h2>All Items in Database</h2>";
$pdo = Database::get();
$stmt = $pdo->prepare('SELECT id, title, category, status, reporter_id, created_at FROM items ORDER BY created_at DESC');
$stmt->execute();
$items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<pre>";
print_r($items);
echo "</pre>";

// Get users
echo "<h2>All Users in Database</h2>";
$stmt = $pdo->prepare('SELECT id, email, name FROM users ORDER BY id DESC');
$stmt->execute();
$users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<pre>";
print_r($users);
echo "</pre>";

// Test query with reporter_id
if (!empty($_GET['reporter_id'])) {
    echo "<h2>Items for reporter_id: " . $_GET['reporter_id'] . "</h2>";
    $items = Item::query(['reporter_id' => $_GET['reporter_id']]);
    echo "<pre>";
    print_r($items);
    echo "</pre>";
}
?>
