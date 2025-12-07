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

echo "<h1>COMPLETE DEBUG INFO</h1>";

$pdo = Database::get();

// Show all users with their IDs
echo "<h2>All Users in Database</h2>";
$stmt = $pdo->prepare('SELECT id, email, name FROM users ORDER BY id');
$stmt->execute();
$users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>User ID</th><th>Name</th><th>Email</th><th>localStorage Key</th></tr>";
foreach($users as $user) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($user['id']) . "</td>";
    echo "<td>" . htmlspecialchars($user['name']) . "</td>";
    echo "<td>" . htmlspecialchars($user['email']) . "</td>";
    echo "<td>user_" . htmlspecialchars($user['id']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Show all items and their reporter_ids
echo "<h2>All Items in Database</h2>";
$stmt = $pdo->prepare('SELECT id, title, status, reporter_id, created_at FROM items ORDER BY id DESC');
$stmt->execute();
$items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Item ID</th><th>Title</th><th>Status</th><th>Reporter ID</th><th>Created</th></tr>";
foreach($items as $item) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($item['id']) . "</td>";
    echo "<td>" . htmlspecialchars($item['title']) . "</td>";
    echo "<td>" . htmlspecialchars($item['status']) . "</td>";
    echo "<td>" . ($item['reporter_id'] ? htmlspecialchars($item['reporter_id']) : '<span style="color:red;">NULL</span>') . "</td>";
    echo "<td>" . htmlspecialchars($item['created_at']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test each user to see their items
echo "<h2>Test Each User - What Items Would They See?</h2>";
foreach($users as $user) {
    $user_id = $user['id'];
    echo "<h3>User ID: " . $user_id . " (" . $user['name'] . ")</h3>";
    
    // Test the query
    $result = Item::query(['reporter_id' => $user_id]);
    
    if(count($result) > 0) {
        echo "<p style='color:green;'><strong>✓ Would see " . count($result) . " items</strong></p>";
        echo "<ul>";
        foreach($result as $item) {
            echo "<li>" . $item['title'] . " (Status: " . $item['status'] . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:red;'><strong>✗ Would see 0 items</strong></p>";
    }
    
    // Show the SQL that would be executed
    echo "<p><small>SQL: SELECT ... FROM items WHERE reporter_id=" . $user_id . " ORDER BY created_at DESC</small></p>";
}

// Test the actual API endpoint
echo "<h2>Test API with User 1</h2>";
echo "<p>Open this in browser:</p>";
echo "<a href='/lostandfound/index.php?route=/api/items%3Freporter_id=1' target='_blank'>http://localhost/lostandfound/index.php?route=/api/items?reporter_id=1</a>";

?>
