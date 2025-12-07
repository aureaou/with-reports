<?php
namespace App\Models;
use App\Database;
class Item {
    public static function create($data) {
        $pdo = Database::get();
        $stmt = $pdo->prepare('INSERT INTO items (title,description,category,faculty_id,status,last_seen_at,reporter_id,created_at,updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())');
        $stmt->execute([
            $data['title'], $data['description'], $data['category'], $data['faculty_id'], $data['status'], $data['last_seen_at'], $data['reporter_id']
        ]);
        return $pdo->lastInsertId();
    }
    public static function find($id) {
        $stmt = Database::get()->prepare('SELECT * FROM items WHERE id=?');
        $stmt->execute([$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    public static function query($filters) {
        $sql = 'SELECT id,title,category,status,faculty_id,created_at,reporter_id,
                (SELECT url FROM item_photos WHERE item_id=items.id ORDER BY id ASC LIMIT 1) AS cover_url
                FROM items WHERE 1=1';
        $params = [];
        if (!empty($filters['q'])) { $sql .= ' AND (title LIKE ? OR description LIKE ?)'; $params[] = '%' . $filters['q'] . '%'; $params[] = '%' . $filters['q'] . '%'; }
        if (!empty($filters['faculty_id'])) { $sql .= ' AND faculty_id=?'; $params[] = $filters['faculty_id']; }
        if (!empty($filters['category'])) { $sql .= ' AND category=?'; $params[] = $filters['category']; }
        if (!empty($filters['status'])) { $sql .= ' AND status=?'; $params[] = $filters['status']; }
        // Only exclude pending items when NOT filtering by reporter_id
        if (empty($filters['status']) && empty($filters['reporter_id'])) { $sql .= " AND status<>'pending'"; }
        if (!empty($filters['reporter_id'])) { $sql .= ' AND reporter_id=?'; $params[] = $filters['reporter_id']; }
        if (!empty($filters['date_from'])) { $sql .= ' AND created_at>=?'; $params[] = $filters['date_from']; }
        if (!empty($filters['date_to'])) { $sql .= ' AND created_at<=?'; $params[] = $filters['date_to']; }
        $stmt = Database::get()->prepare($sql . ' ORDER BY created_at DESC');
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
