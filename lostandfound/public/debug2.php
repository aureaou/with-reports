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

echo "<h1>DEBUG PAGE</h1>";

// Get all items
echo "<h2>All Items in Database</h2>";
$pdo = Database::get();
$stmt = $pdo->prepare('SELECT id, title, category, status, reporter_id, created_at FROM items ORDER BY created_at DESC');
$stmt->execute();
$items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Title</th><th>Category</th><th>Status</th><th>Reporter ID</th><th>Created At</th></tr>";
foreach($items as $item) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($item['id']) . "</td>";
    echo "<td>" . htmlspecialchars($item['title']) . "</td>";
    echo "<td>" . htmlspecialchars($item['category']) . "</td>";
    echo "<td>" . htmlspecialchars($item['status']) . "</td>";
    echo "<td>" . ($item['reporter_id'] ? htmlspecialchars($item['reporter_id']) : 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($item['created_at']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Get users
echo "<h2>All Users in Database</h2>";
$stmt = $pdo->prepare('SELECT id, email, name FROM users ORDER BY id DESC');
$stmt->execute();
$users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Name</th><th>Email</th></tr>";
foreach($users as $user) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($user['id']) . "</td>";
    echo "<td>" . htmlspecialchars($user['name']) . "</td>";
    echo "<td>" . htmlspecialchars($user['email']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test query with reporter_id
if (!empty($_GET['reporter_id'])) {
    echo "<h2>Items for reporter_id: " . htmlspecialchars($_GET['reporter_id']) . "</h2>";
    $items = Item::query(['reporter_id' => $_GET['reporter_id']]);
    if(count($items) > 0) {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Title</th><th>Status</th></tr>";
        foreach($items as $item) {
            echo "<tr><td>" . $item['id'] . "</td><td>" . $item['title'] . "</td><td>" . $item['status'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color:red;'>No items found for this reporter_id</p>";
    }
}

// Test query for all items with pending status
echo "<h2>All items with pending status</h2>";
$items = Item::query(['status' => 'pending']);
if(count($items) > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Title</th><th>Reporter ID</th><th>Status</th></tr>";
    foreach($items as $item) {
        echo "<tr><td>" . $item['id'] . "</td><td>" . $item['title'] . "</td><td>" . ($item['reporter_id'] ? $item['reporter_id'] : 'NULL') . "</td><td>" . $item['status'] . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No pending items</p>";
}

// Check if location_details column exists
echo "<h2>Items Table Structure</h2>";
$stmt = $pdo->prepare("SHOW COLUMNS FROM items");
$stmt->execute();
$columns = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<ul>";
foreach($columns as $col) {
    echo "<li>" . $col['Field'] . " - " . $col['Type'] . "</li>";
}
echo "</ul>";

?>
