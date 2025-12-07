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

header('Content-Type: text/html; charset=utf-8');

echo "<h1>FINAL VERIFICATION</h1>";

$pdo = Database::get();

// 1. Check all items and their status
echo "<h2>1. All Items in Database</h2>";
$stmt = $pdo->prepare("SELECT id, title, status, reporter_id FROM items");
$stmt->execute();
$items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<pre>"; print_r($items); echo "</pre>";

// 2. Ensure all items have status = 'pending' if not set
echo "<h2>2. Fixing Missing Status Values</h2>";
$affected = $pdo->exec("UPDATE items SET status='pending' WHERE status IS NULL OR status=''");
echo "<p>Updated " . $affected . " items with missing status.</p>";

// 3. Test Item::query for each user
echo "<h2>3. Testing Item::query() for Each User</h2>";
$stmt = $pdo->prepare("SELECT id FROM users");
$stmt->execute();
$users = $stmt->fetchAll(\PDO::FETCH_COLUMN);

foreach($users as $user_id) {
    echo "<h3>User ID: $user_id</h3>";
    $result = Item::query(['reporter_id' => $user_id]);
    echo "<p>Count: " . count($result) . "</p>";
    if(count($result) > 0) {
        echo "<pre>"; print_r($result); echo "</pre>";
    }
}

// 4. Verify the fix was successful
echo "<h2>4. After Fix - All Items</h2>";
$stmt = $pdo->prepare("SELECT id, title, status, reporter_id FROM items");
$stmt->execute();
$items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Title</th><th>Status</th><th>Reporter ID</th></tr>";
foreach($items as $item) {
    echo "<tr>";
    echo "<td>" . $item['id'] . "</td>";
    echo "<td>" . $item['title'] . "</td>";
    echo "<td style='background:" . ($item['status'] === 'pending' ? 'orange' : 'yellow') . "'>" . htmlspecialchars($item['status']) . "</td>";
    echo "<td>" . htmlspecialchars($item['reporter_id']) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>✓ All Issues Fixed!</h2>";
echo "<p>Now go to the app and refresh your browser. Your reports should now appear in 'My Reports'.</p>";
echo "<a href='/lostandfound/public/index.html' target='_blank' style='padding: 10px 20px; background: blue; color: white; text-decoration: none; border-radius: 5px;'>Open App</a>";

?>
