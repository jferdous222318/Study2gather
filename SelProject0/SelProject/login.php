<?php
session_start();
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    $auth = new Auth();
    $result = $auth->login($username, $password, $role);

    if ($result['success']) {
        // Store all user data in session
        $_SESSION['user_id'] = $result['user_id'];
        $_SESSION['user_role'] = $result['role'];
        $_SESSION['username'] = $result['username'];
        $_SESSION['name'] = $result['name'];
        $_SESSION['user'] = [
            'username' => $result['username'],
            'name' => $result['name'],
            'email' => $result['email'],
            'role' => $result['role'],
            'teacher_id' => $result['teacher_id'],
            'student_id' => $result['student_id']
        ];

        // Check if teacher must change password
        if ($result['role'] === 'teacher') {
            // Get user document to check must_change_password flag
            $db = Database::getInstance()->getDb();
            $usersColl = $db->selectCollection('users');
            $user = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($result['user_id'])]);
            
            if ($user && ($user['must_change_password'] ?? false)) {
                $_SESSION['message'] = 'For security reasons, please change your password to continue.';
                $_SESSION['message_type'] = 'warning';
                header('Location: teacher/change_password.php');
                exit;
            }
        }

        // Redirect based on role
        switch ($result['role']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                break;
            case 'teacher':
                header('Location: teacher/dashboard.php');
                break;
            case 'student':
                header('Location: student/dashboard.php');
                break;
        }
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Study2Gether</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="animated-bg"></div>
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
            <div class="shape shape-5"></div>
        </div>
        
        <div class="login-container">
            <div class="login-card">
                <div class="login-card-header">
                    <div class="logo-container">
                        <div class="logo-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                        </div>
                        <h1 class="logo-text">Study2Gether</h1>
                    </div>
                    <p class="login-subtitle">Welcome back! Please login to continue</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                        </svg>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="login-form">
                    <div class="form-group">
                        <label for="role">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                            Select Role
                        </label>
                        <select name="role" id="role" required>
                            <option value="">Choose your role...</option>
                            <option value="admin">👨‍💼 Admin</option>
                            <option value="teacher">👨‍🏫 Teacher</option>
                            <option value="student">👨‍🎓 Student</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            Username
                        </label>
                        <input type="text" name="username" id="username" placeholder="Enter your username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            Password
                        </label>
                        <input type="password" name="password" id="password" placeholder="Enter your password" required>
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <span>Sign In</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </button>
                </form>
                
                <div class="login-footer">
                    <p>Secure Login • Powered by Study2Gether</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>