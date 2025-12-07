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

$pdo = Database::get();

echo "<h1>Database Schema & Data Check</h1>";

// Check items table structure
echo "<h2>Items Table Structure</h2>";
$stmt = $pdo->prepare("DESCRIBE items");
$stmt->execute();
$columns = $stmt->fetchAll(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
foreach($columns as $col) {
    echo "<tr>";
    echo "<td>" . $col['Field'] . "</td>";
    echo "<td>" . $col['Type'] . "</td>";
    echo "<td>" . $col['Null'] . "</td>";
    echo "<td>" . ($col['Key'] ?: '-') . "</td>";
    echo "<td>" . ($col['Default'] ?: 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check the actual data in items
echo "<h2>Item #1 Raw Data</h2>";
$stmt = $pdo->prepare("SELECT * FROM items WHERE id=1");
$stmt->execute();
$item = $stmt->fetch(\PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='5'>";
foreach($item as $key => $value) {
    echo "<tr>";
    echo "<td><strong>" . htmlspecialchars($key) . "</strong></td>";
    echo "<td>" . (is_null($value) ? '<span style="color:red;">NULL</span>' : htmlspecialchars($value)) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Update the item's status if it's empty
echo "<h2>Fix Status if Needed</h2>";
if(empty($item['status'])) {
    echo "<p style='color:orange;'>⚠️ Item status is empty. Updating to 'pending'...</p>";
    $stmt = $pdo->prepare("UPDATE items SET status='pending' WHERE id=1");
    $stmt->execute();
    echo "<p style='color:green;'>✓ Updated!</p>";
} else {
    echo "<p style='color:green;'>✓ Item status is: " . htmlspecialchars($item['status']) . "</p>";
}

?>
