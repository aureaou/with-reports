<?php
require __DIR__ . '/../src/Database.php';

use App\Database;

header('Content-Type: application/json');

try {
    $pdo = Database::get();
    
    // Get list of existing columns
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    
    $migrations = [];
    
    // Migration 1: Add first_name
    if (!in_array('first_name', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN first_name VARCHAR(80) AFTER name");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN first_name VARCHAR(80) AFTER name'
        ];
        $columns[] = 'first_name';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'first_name column already exists'
        ];
    }
    
    // Migration 2: Add last_name
    if (!in_array('last_name', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_name VARCHAR(80) AFTER first_name");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN last_name VARCHAR(80) AFTER first_name'
        ];
        $columns[] = 'last_name';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'last_name column already exists'
        ];
    }
    
    // Migration 3: Add middle_name
    if (!in_array('middle_name', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN middle_name VARCHAR(80) AFTER last_name");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN middle_name VARCHAR(80) AFTER last_name'
        ];
        $columns[] = 'middle_name';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'middle_name column already exists'
        ];
    }
    
    // Migration 4: Add gender
    if (!in_array('gender', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN gender ENUM('male', 'female', 'other') AFTER phone");
        $migrations[] = [
            'success' => true,
            'query' => "ALTER TABLE users ADD COLUMN gender ENUM('male', 'female', 'other') AFTER phone"
        ];
        $columns[] = 'gender';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'gender column already exists'
        ];
    }
    
    // Migration 5: Add suffix
    if (!in_array('suffix', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN suffix VARCHAR(30) AFTER gender");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN suffix VARCHAR(30) AFTER gender'
        ];
        $columns[] = 'suffix';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'suffix column already exists'
        ];
    }
    
    // Migration 6: Add contact_number
    if (!in_array('contact_number', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN contact_number VARCHAR(20) AFTER suffix");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN contact_number VARCHAR(20) AFTER suffix'
        ];
        $columns[] = 'contact_number';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'contact_number column already exists'
        ];
    }
    
    // Migration 7: Add birthday
    if (!in_array('birthday', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN birthday DATE AFTER contact_number");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN birthday DATE AFTER contact_number'
        ];
        $columns[] = 'birthday';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'birthday column already exists'
        ];
    }
    
    // Migration 8: Add user_type
    if (!in_array('user_type', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN user_type ENUM('student', 'faculty', 'guest') DEFAULT 'guest' AFTER role_id");
        $migrations[] = [
            'success' => true,
            'query' => "ALTER TABLE users ADD COLUMN user_type ENUM('student', 'faculty', 'guest') DEFAULT 'guest' AFTER role_id"
        ];
        $columns[] = 'user_type';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'user_type column already exists'
        ];
    }
    
    // Migration 9: Add student_id
    if (!in_array('student_id', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN student_id VARCHAR(20) AFTER user_type");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE users ADD COLUMN student_id VARCHAR(20) AFTER user_type'
        ];
        $columns[] = 'student_id';
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'student_id column already exists'
        ];
    }
    
    // Check items table columns
    $itemColumns = $pdo->query("SHOW COLUMNS FROM items")->fetchAll(PDO::FETCH_COLUMN);
    
    // Migration: Add location_details to items if not exists
    if (!in_array('location_details', $itemColumns)) {
        $pdo->exec("ALTER TABLE items ADD COLUMN location_details VARCHAR(255) NULL AFTER status");
        $migrations[] = [
            'success' => true,
            'query' => 'ALTER TABLE items ADD COLUMN location_details VARCHAR(255) NULL AFTER status'
        ];
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'location_details column already exists in items'
        ];
    }
    
    // Check if status enum includes 'pending'
    $statusCheck = $pdo->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='items' AND COLUMN_NAME='status'")->fetch();
    if ($statusCheck && strpos($statusCheck['COLUMN_TYPE'], 'pending') === false) {
        $pdo->exec("ALTER TABLE items MODIFY COLUMN status ENUM('pending','lost','found','verified','claimed') NOT NULL DEFAULT 'pending'");
        $migrations[] = [
            'success' => true,
            'query' => "ALTER TABLE items MODIFY COLUMN status ENUM('pending','lost','found','verified','claimed') NOT NULL DEFAULT 'pending'"
        ];
    } else {
        $migrations[] = [
            'success' => true,
            'query' => 'items status enum already includes pending'
        ];
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'All migrations completed successfully',
        'migrations' => $migrations
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'migrations' => []
    ]);
}
