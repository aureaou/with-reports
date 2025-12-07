<?php
namespace App;
use PDO;
class Database {
    private static $pdo;
    public static function get() {
        if (!self::$pdo) {
            $config = require __DIR__ . '/../config/config.php';
            $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        }
        return self::$pdo;
    }
}
