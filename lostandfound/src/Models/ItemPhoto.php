<?php
namespace App\Models;
use App\Database;
class ItemPhoto {
    public static function add($item_id, $url) {
        $stmt = Database::get()->prepare('INSERT INTO item_photos (item_id,url,created_at) VALUES (?,?,NOW())');
        $stmt->execute([$item_id, $url]);
    }
    public static function forItem($item_id) {
        $stmt = Database::get()->prepare('SELECT id,url FROM item_photos WHERE item_id=?');
        $stmt->execute([$item_id]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
