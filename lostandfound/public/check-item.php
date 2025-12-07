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

// Get the item directly from database
$stmt = $pdo->prepare('SELECT * FROM items WHERE id=1');
$stmt->execute();
$item = $stmt->fetch(\PDO::FETCH_ASSOC);

echo "<h2>Item Details from Database</h2>";
echo "<pre>";
print_r($item);
echo "</pre>";

// Test the Item query function
use App\Models\Item;
$items = Item::query(['reporter_id' => 1]);

echo "<h2>Item::query() Result for reporter_id=1</h2>";
echo "<pre>";
print_r($items);
echo "</pre>";

// Check the actual SQL being executed
echo "<h2>SQL Query Analysis</h2>";
echo "<p>The query should be selecting these columns:</p>";
echo "<ul>";
echo "<li>id</li>";
echo "<li>title</li>";
echo "<li>category</li>";
echo "<li>status</li>";
echo "<li>faculty_id</li>";
echo "<li>created_at</li>";
echo "<li>reporter_id</li>";
echo "<li>cover_url (from subquery)</li>";
echo "</ul>";

?>
