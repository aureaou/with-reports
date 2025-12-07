<?php
namespace App\Models;
use App\Database;
class User {
    public static function findByEmail($email) {
        $stmt = Database::get()->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    public static function findById($id) {
        $stmt = Database::get()->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    public static function getRoleId($roleName) {
        $stmt = Database::get()->prepare('SELECT id FROM roles WHERE name=?');
        $stmt->execute([$roleName]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? intval($row['id']) : null;
    }
    public static function studentRoleId() {
        return self::getRoleId('student');
    }
    public static function create($data) {
        $pdo = Database::get();
        $userType = $data['user_type'] ?? 'guest';
        
        // Get or create role
        $roleName = ($userType === 'student') ? 'student' : 'guest';
        $roleId = self::getRoleId($roleName);
        if (!$roleId) {
            $pdo->exec("INSERT INTO roles (name) VALUES ('$roleName')");
            $roleId = intval($pdo->lastInsertId());
        }
        
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, phone, contact_number, role_id, faculty_id, 
            created_at, updated_at, student_id, first_name, last_name, middle_name, birthday, suffix, gender, user_type)
            VALUES (?,?,?,?,?,?,?,NOW(),NOW(),?,?,?,?,?,?,?,?)');
        $stmt->execute([
            trim($data['first_name'] . ' ' . ($data['middle_name'] ?? '') . ' ' . $data['last_name']),
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['phone'] ?? null,
            $data['contact_number'] ?? null,
            $roleId,
            $data['faculty_id'] ?? null,
            $data['student_id'] ?? null,
            $data['first_name'],
            $data['last_name'],
            $data['middle_name'] ?? null,
            $data['birthday'] ?? null,
            $data['suffix'] ?? null,
            $data['gender'] ?? null,
            $userType
        ]);
        return $pdo->lastInsertId();
    }
    public static function createStudent($data) {
        $data['user_type'] = 'student';
        return self::create($data);
    }
}
