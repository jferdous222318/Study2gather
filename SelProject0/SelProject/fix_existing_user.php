<?php
/**
 * Fix Existing Users - Add Username Field
 */
require_once 'config/config.php';
require_once 'config/database.php';

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');

echo "<h2>Fixing Existing Users</h2>";
echo "<hr>";

// Get all users
$all_users = $usersColl->find()->toArray();

echo "<p>Found " . count($all_users) . " users</p>";

foreach ($all_users as $user) {
    $updates = [];
    $needs_update = false;
    
    // Check if username is missing
    if (!isset($user['username']) || empty($user['username'])) {
        // Generate username from email or name
        if (isset($user['email'])) {
            $username = explode('@', $user['email'])[0]; // Get part before @
        } else {
            $username = strtolower(str_replace(' ', '', $user['name']));
        }
        
        // Make unique if needed
        $counter = 1;
        $original_username = $username;
        while ($usersColl->findOne(['username' => $username, '_id' => ['$ne' => $user['_id']]])) {
            $username = $original_username . $counter;
            $counter++;
        }
        
        $updates['username'] = $username;
        $needs_update = true;
        echo "<p>➕ Adding username '<strong>$username</strong>' to {$user['name']}</p>";
    }
    
    // Check if password is missing or null
    if (!isset($user['password']) || $user['password'] === null || empty($user['password'])) {
        $default_password = $user['role'] . '123'; // admin123, teacher123, student123
        $updates['password'] = password_hash($default_password, PASSWORD_BCRYPT);
        $updates['password_set'] = false;
        $needs_update = true;
        echo "<p>🔐 Setting password '<strong>$default_password</strong>' for {$user['name']}</p>";
    }
    
    // Ensure status exists
    if (!isset($user['status'])) {
        $updates['status'] = 'active';
        $needs_update = true;
        echo "<p>✅ Setting status 'active' for {$user['name']}</p>";
    }
    
    if ($needs_update) {
        $result = $usersColl->updateOne(
            ['_id' => $user['_id']],
            ['$set' => $updates]
        );
        
        if ($result->getModifiedCount()) {
            echo "<p style='color:green;'>✓ Successfully updated {$user['name']}</p>";
            
            // Show new credentials
            if (isset($updates['username'])) {
                echo "<div style='background:#e7f3ff; padding:10px; margin:10px 0; border-left:4px solid #667eea;'>";
                echo "<strong>New Login Credentials:</strong><br>";
                echo "Name: {$user['name']}<br>";
                echo "Role: {$user['role']}<br>";
                echo "Username: <code>{$updates['username']}</code><br>";
                if (isset($updates['password'])) {
                    $default_password = $user['role'] . '123';
                    echo "Password: <code>$default_password</code>";
                }
                echo "</div>";
            }
        } else {
            echo "<p style='color:orange;'>⚠ No changes made to {$user['name']}</p>";
        }
        
        echo "<hr>";
    } else {
        echo "<p style='color:gray;'>✓ {$user['name']} is already OK</p><hr>";
    }
}

echo "<h3>Summary - All User Credentials:</h3>";
echo "<table border='1' cellpadding='10' cellspacing='0' style='border-collapse:collapse; width:100%;'>";
echo "<tr style='background:#667eea; color:white;'>
        <th>Name</th>
        <th>Role</th>
        <th>Username</th>
        <th>Email</th>
        <th>Has Password?</th>
        <th>Default Password</th>
      </tr>";

$users_after = $usersColl->find()->toArray();
foreach ($users_after as $u) {
    $has_pass = isset($u['password']) && !empty($u['password']) && $u['password'] !== null;
    $default_pass = $u['role'] . '123';
    
    echo "<tr>";
    echo "<td><strong>" . htmlspecialchars($u['name']) . "</strong></td>";
    echo "<td>" . ucfirst($u['role']) . "</td>";
    echo "<td><code>" . htmlspecialchars($u['username'] ?? 'N/A') . "</code></td>";
    echo "<td>" . htmlspecialchars($u['email'] ?? 'N/A') . "</td>";
    echo "<td style='color:" . ($has_pass ? 'green' : 'red') . ";'>" . ($has_pass ? '✅ Yes' : '❌ No') . "</td>";
    echo "<td><code>$default_pass</code></td>";
    echo "</tr>";
}
echo "</table>";

echo "<div style='margin-top:30px; padding:20px; background:#d4edda; border:2px solid #28a745; border-radius:8px;'>";
echo "<h3 style='color:#155724;'>✅ All Done! You can now login with:</h3>";
echo "<ul>";
foreach ($users_after as $u) {
    if (isset($u['username'])) {
        echo "<li><strong>{$u['name']}</strong> - Username: <code>{$u['username']}</code>, Password: <code>{$u['role']}123</code></li>";
    }
}
echo "</ul>";
echo "<a href='login.php' style='display:inline-block; margin-top:10px; padding:10px 20px; background:#667eea; color:white; text-decoration:none; border-radius:5px;'>Go to Login Page →</a>";
echo "</div>";
?>