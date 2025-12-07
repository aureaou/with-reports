<?php
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base = __DIR__ . '/../src/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $rel = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    $file = $base . $rel;
    if (file_exists($file)) require $file;
});
use App\Controllers\FacultyController;
use App\Controllers\ItemController;
use App\Controllers\ClaimController;
use App\Controllers\AuthController;
if (session_status() === PHP_SESSION_NONE) session_start();
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$route = $_GET['route'] ?? null;
if ($route) { $uri = $route; }
// Normalize path to be relative to the public base when served under a subfolder
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($base && $base !== '/' && strpos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
    if ($uri === '' || $uri === false) { $uri = '/'; }
}
$method = $_SERVER['REQUEST_METHOD'];
if ($uri === '/api/faculties' && $method === 'GET') { (new FacultyController)->index(); }
if ($uri === '/api/items' && $method === 'GET') { (new ItemController)->index(); }
if ($uri === '/api/items/map' && $method === 'GET') { (new ItemController)->map(); }
if ($uri === '/api/items' && $method === 'POST') { (new ItemController)->store(); }
if (preg_match('#^/api/items/(\d+)$#', $uri, $m) && $method === 'GET') { (new ItemController)->show(intval($m[1])); }
if (preg_match('#^/api/items/(\d+)$#', $uri, $m) && $method === 'PUT') { (new ItemController)->update(intval($m[1])); }
if (preg_match('#^/api/items/(\d+)$#', $uri, $m) && $method === 'DELETE') { 
    $id = intval($m[1]);
    $item = App\Models\Item::find($id);
    $requestReporter = $_GET['reporter_id'] ?? null;
    $sessionOk = (!empty($_SESSION['user_id']) && ($item && $item['reporter_id'] == $_SESSION['user_id']));
    $paramOk = ($item && $requestReporter && $item['reporter_id'] == $requestReporter);
    if ($item && ($sessionOk || $paramOk)) {
        $pdo = App\Database::get();
        $pdo->prepare('DELETE FROM items WHERE id=?')->execute([$id]);
        App\Utils\Response::json(['ok'=>true]);
    } else {
        App\Utils\Response::json(['error'=>'Not allowed'],403);
    }
}
if (preg_match('#^/api/items/(\d+)/claims$#', $uri, $m) && $method === 'POST') { (new ClaimController)->store(intval($m[1])); }
// Auth
if ($uri === '/api/auth/register' && $method === 'POST') { (new AuthController)->register(); }
if ($uri === '/api/auth/login' && $method === 'POST') { (new AuthController)->login(); }
if ($uri === '/api/auth/logout' && $method === 'POST') { (new AuthController)->logout(); }
if ($uri === '/api/auth/me' && $method === 'GET') { (new AuthController)->me(); }
if ($uri === '/' || $uri === '') { readfile(__DIR__ . '/index.html'); exit; }
http_response_code(404); echo 'Not Found';
