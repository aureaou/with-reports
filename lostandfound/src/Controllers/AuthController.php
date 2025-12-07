<?php
namespace App\Controllers;
use App\Models\User;
use App\Utils\Response;
class AuthController {
    private function ensureSession() { if (session_status() === PHP_SESSION_NONE) session_start(); }
    private function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    private function validatePassword($pwd) {
        if (preg_match('/\s/', $pwd)) return false;
        $len = strlen($pwd) >= 8;
        $up = preg_match('/[A-Z]/', $pwd);
        $low = preg_match('/[a-z]/', $pwd);
        $num = preg_match('/\d/', $pwd);
        $spe = preg_match('/[\@\#\$\%\^\&\*]/', $pwd);
        return $len && $up && $low && $num && $spe;
    }
    public function register() {
        try {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            $first = $_POST['first_name'] ?? '';
            $last = $_POST['last_name'] ?? '';
            $middle = $_POST['middle_name'] ?? null;
            $birthday = $_POST['birthday'] ?? null;
            $suffix = $_POST['suffix'] ?? null;
            $gender = $_POST['gender'] ?? null;
            $contact = $_POST['contact_number'] ?? null;
            $userType = $_POST['user_type'] ?? 'guest';
            $studentId = $_POST['student_id'] ?? null;
            $facultyId = $_POST['faculty_id'] ?? null;
            
            // Validation
            if (!$first) Response::json(['error'=>'First name is required'],422);
            if (!$last) Response::json(['error'=>'Last name is required'],422);
            if (!$contact) Response::json(['error'=>'Contact number is required'],422);
            if (!$gender) Response::json(['error'=>'Gender is required'],422);
            if (!$email) Response::json(['error'=>'Email is required'],422);
            if (!$this->validateEmail($email)) Response::json(['error'=>'Invalid email format'],422);
            if (User::findByEmail($email)) Response::json(['error'=>'Email already registered'],409);
            if ($password !== $confirm) Response::json(['error'=>'Passwords do not match'],422);
            if (!$this->validatePassword($password)) {
                Response::json(['error'=>'Password must be at least 8 characters with uppercase, lowercase, number and special character (@#$%^&*)'],422);
            }
            
            // Type-specific validation
            if ($userType === 'student') {
                if (!$studentId) Response::json(['error'=>'Student ID is required for students'],422);
                if (!preg_match('/^\d{4}\s?\d{4}$/', str_replace('-', ' ', $studentId))) {
                    Response::json(['error'=>'Invalid student ID format (expected 4 digits-4 digits)'],422);
                }
            }
            
            $id = User::create([
                'email'=>$email,
                'password'=>$password,
                'student_id'=>$studentId,
                'first_name'=>$first,
                'last_name'=>$last,
                'middle_name'=>$middle,
                'birthday'=>$birthday,
                'suffix'=>$suffix,
                'gender'=>$gender,
                'contact_number'=>$contact,
                'user_type'=>$userType,
                'faculty_id'=>$facultyId,
            ]);
            
            $this->ensureSession(); 
            $_SESSION['user_id'] = $id; 
            Response::json(['id'=>$id],201);
        } catch (\Exception $e) {
            error_log('Register error: ' . $e->getMessage());
            Response::json(['error'=>$e->getMessage()],500);
        }
    }
    public function login() {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (!$email || !$password) Response::json(['error'=>'Email and password are required'],422);
        
        $user = User::findByEmail($email);
        if (!$user) Response::json(['error'=>'Invalid credentials'],401);
        if (!password_verify($password, $user['password_hash'])) Response::json(['error'=>'Invalid credentials'],401);
        
        $this->ensureSession(); 
        $_SESSION['user_id'] = $user['id'];
        Response::json(['id'=>$user['id'],'name'=>$user['name'],'email'=>$user['email']]);
    }
    public function logout() {
        $this->ensureSession(); 
        session_destroy(); 
        Response::json(['ok'=>true]);
    }
    public function me() {
        $this->ensureSession(); 
        if (!empty($_SESSION['user_id'])) {
            $user = User::findById($_SESSION['user_id']);
            Response::json(['id'=>$_SESSION['user_id'], 'name'=>$user['name'], 'email'=>$user['email']]);
        } else { 
            Response::json(['id'=>null]); 
        }
    }
}
