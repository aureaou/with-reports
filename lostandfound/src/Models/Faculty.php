<?php
namespace App\Models;
use App\Database;
class Faculty {
    public static function all() {
        $stmt = Database::get()->query('SELECT id,name,code FROM faculties');
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function findByKeyword($kw){
        $kw = trim($kw);
        if($kw==='') return null;
        $pdo = Database::get();
        $stmt = $pdo->prepare('SELECT id,name,code FROM faculties WHERE name LIKE ? OR code LIKE ? LIMIT 1');
        $like = '%'.str_replace('%','\\%',$kw).'%';
        $stmt->execute([$like,$like]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function first(){
        $stmt = Database::get()->query('SELECT id,name,code FROM faculties ORDER BY id ASC LIMIT 1');
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
}
