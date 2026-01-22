<?php
/**
 * Teacher - Change Password
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Change Password';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Get current user
    $user = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($_SESSION['user_id'])]);

    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($current_password === $new_password) {
        $error = 'New password must be different from current password.';
    } else {
        // Update password
        $usersColl->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($_SESSION['user_id'])],
            ['$set' => [
                'password' => password_hash($new_password, PASSWORD_DEFAULT),
                'must_change_password' => false,
                'password_changed_at' => new MongoDB\BSON\UTCDateTime()
            ]]
        );

        $success = 'Password changed successfully!';
    }
}

// Check if user must change password
$user = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($_SESSION['user_id'])]);
$must_change = $user['must_change_password'] ?? false;
?>

<style>
    .password-container {
        max-width: 600px;
        margin: 40px auto;
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .password-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .password-icon {
        font-size: 4em;
        margin-bottom: 15px;
    }

    .password-title {
        font-size: 1.8em;
        font-weight: 600;
        color: #333;
        margin: 0;
    }

    .must-change-notice {
        background: #fff3cd;
        color: #856404;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        border-left: 4px solid #ffc107;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 1em;
        transition: border-color 0.3s ease;
        box-sizing: border-box;
    }

    .form-group input:focus {
        outline: none;
        border-color: #667eea;
    }

    .form-group small {
        display: block;
        margin-top: 5px;
        color: #666;
        font-size: 0.85em;
    }

    .password-requirements {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .password-requirements h4 {
        margin: 0 0 10px 0;
        font-size: 0.9em;
        color: #666;
    }

    .password-requirements ul {
        margin: 0;
        padding-left: 20px;
    }

    .password-requirements li {
        font-size: 0.85em;
        color: #666;
        margin-bottom: 5px;
    }

    .btn-container {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn {
        flex: 1;
        padding: 12px 24px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s ease;
        text-decoration: none;
        text-align: center;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .alert {
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .password-strength {
        margin-top: 5px;
        height: 4px;
        background: #e0e0e0;
        border-radius: 2px;
        overflow: hidden;
    }

    .password-strength-bar {
        height: 100%;
        transition: width 0.3s ease, background 0.3s ease;
    }
</style>

<div class="password-container">
    <div class="password-header">
        <div class="password-icon">🔐</div>
        <h1 class="password-title">Change Password</h1>
    </div>

    <?php if ($must_change): ?>
        <div class="must-change-notice">
            <strong>⚠️ Password Change Required</strong><br>
            For security reasons, you must change your password before continuing.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
            <br><small>You can now <a href="dashboard.php">return to dashboard</a></small>
        </div>
    <?php endif; ?>

    <div class="password-requirements">
        <h4>Password Requirements:</h4>
        <ul>
            <li>✓ Minimum 6 characters long</li>
            <li>✓ Different from your current password</li>
            <li>✓ Recommended: Mix of uppercase, lowercase, numbers, and symbols</li>
        </ul>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" required placeholder="Enter your current password">
        </div>

        <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" id="new_password" required minlength="6" placeholder="Enter new password">
            <div class="password-strength">
                <div class="password-strength-bar" id="strength-bar"></div>
            </div>
        </div>

        <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required minlength="6" placeholder="Re-enter new password">
        </div>

        <div class="btn-container">
            <?php if (!$must_change): ?>
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">Change Password</button>
        </div>
    </form>
</div>

<script>
// Password strength indicator
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('strength-bar');
    let strength = 0;

    if (password.length >= 6) strength += 25;
    if (password.length >= 10) strength += 25;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
    if (/\d/.test(password) && /[!@#$%^&*]/.test(password)) strength += 25;

    strengthBar.style.width = strength + '%';
    
    if (strength <= 25) {
        strengthBar.style.background = '#dc3545';
    } else if (strength <= 50) {
        strengthBar.style.background = '#ffc107';
    } else if (strength <= 75) {
        strengthBar.style.background = '#28a745';
    } else {
        strengthBar.style.background = '#007bff';
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>