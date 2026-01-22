<?php
/**
 * Authentication Class
 */
class Auth {
    private $db;
    
    public function __construct() {
        $database = Database::getInstance();
        $this->db = $database->getDb();
    }
    
    /**
     * Login user
     */
    public function login($username, $password, $role) {
        $collection = $this->db->selectCollection($role . 's');
        
        $user = $collection->findOne([
            'username' => $username,
            'role' => $role
        ]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        return [
            'success' => true,
            'user_id' => (string)$user['_id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'name' => $user['name'] ?? $user['username'],
            'email' => $user['email'] ?? null,
            'teacher_id' => $user['teacher_id'] ?? null,  // Add this
            'student_id' => $user['student_id'] ?? null   // Add this
        ];
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Require login
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: ../login.php');
            exit;
        }
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($role) {
        self::requireLogin();
        if ($_SESSION['user_role'] !== $role) {
            header('Location: ../login.php');
            exit;
        }
    }
    
    /**
     * Logout
     */
    public function logout() {
        session_destroy();
        header('Location: ../login.php');
        exit;
    }
}
?>