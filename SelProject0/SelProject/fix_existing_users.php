<?php
/**
 * Fix Existing Users - Add Username Field
 */
require_once 'config/config.php';
require_once 'config/database.php';

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fix Existing Users</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        h2 { 
            color: #333; 
            margin-bottom: 20px;
            font-size: 2em;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        h3 {
            color: #667eea;
            margin: 30px 0 15px;
        }
        .user-fix {
            background: #f8f9fa;
            padding: 15px;
            margin: 15px 0;
            border-left: 4px solid #667eea;
            border-radius: 5px;
        }
        .success { border-left-color: #28a745; background: #d4edda; }
        .info { border-left-color: #17a2b8; background: #d1ecf1; }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0;
        }
        thead {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        th, td { 
            padding: 12px; 
            text-align: left; 
            border: 1px solid #ddd; 
        }
        tr:nth-child(even) { background: #f9f9f9; }
        code {
            background: #f4f4f4;
            padding: 3px 8px;
            border-radius: 4px;
            font-family: monospace;
            color: #c7254e;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin: 10px 5px 0;
            font-weight: 600;
        }
        .btn:hover { background: #5568d3; }
        .summary {
            margin-top: 30px;
            padding: 20px;
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>🔧 Fix Existing Users</h2>
        
        <?php
        // Get all users
        $all_users = $usersColl->find()->toArray();
        
        echo "<p>Found <strong>" . count($all_users) . "</strong> users in database</p>";
        echo "<hr style='margin: 20px 0;'>";
        
        $fixed_count = 0;
        
        foreach ($all_users as $user) {
            $updates = [];
            $needs_update = false;
            $fixes = [];
            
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
                $fixes[] = "Added username: <code>$username</code>";
            }
            
            // Check if password is missing or null
            if (!isset($user['password']) || $user['password'] === null || empty($user['password'])) {
                $default_password = $user['role'] . '123'; // admin123, teacher123, student123
                $updates['password'] = password_hash($default_password, PASSWORD_BCRYPT);
                $updates['password_set'] = false;
                $needs_update = true;
                $fixes[] = "Set password: <code>$default_password</code>";
            }
            
            // Ensure status exists
            if (!isset($user['status'])) {
                $updates['status'] = 'active';
                $needs_update = true;
                $fixes[] = "Set status: active";
            }
            
            if ($needs_update) {
                $result = $usersColl->updateOne(
                    ['_id' => $user['_id']],
                    ['$set' => $updates]
                );
                
                if ($result->getModifiedCount()) {
                    echo "<div class='user-fix success'>";
                    echo "✅ <strong>" . htmlspecialchars($user['name']) . "</strong> (" . ucfirst($user['role']) . ")<br>";
                    echo implode('<br>', $fixes);
                    echo "</div>";
                    $fixed_count++;
                }
            } else {
                echo "<div class='user-fix info'>";
                echo "ℹ️ <strong>" . htmlspecialchars($user['name']) . "</strong> - Already OK";
                echo "</div>";
            }
        }
        
        echo "<hr style='margin: 30px 0;'>";
        
        if ($fixed_count > 0) {
            echo "<div class='user-fix success'>";
            echo "<h3 style='margin:0; color:#155724;'>✅ Fixed $fixed_count user(s)</h3>";
            echo "</div>";
        }
        ?>

        <h3>📋 All User Credentials</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Default Password</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $users_after = $usersColl->find()->toArray();
                foreach ($users_after as $u):
                    $default_pass = $u['role'] . '123';
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($u['name']); ?></strong></td>
                    <td><?php echo ucfirst($u['role']); ?></td>
                    <td><code><?php echo htmlspecialchars($u['username'] ?? 'N/A'); ?></code></td>
                    <td><?php echo htmlspecialchars($u['email'] ?? 'N/A'); ?></td>
                    <td><code><?php echo $default_pass; ?></code></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary">
            <h3 style="color:#155724; margin-top:0;">🎉 All Done! You can now login:</h3>
            <ul style="margin: 15px 0;">
                <?php foreach ($users_after as $u): ?>
                    <?php if (isset($u['username'])): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($u['name']); ?></strong> 
                        (<?php echo ucfirst($u['role']); ?>)<br>
                        Username: <code><?php echo htmlspecialchars($u['username']); ?></code>, 
                        Password: <code><?php echo $u['role']; ?>123</code>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <a href="login.php" class="btn">→ Go to Login Page</a>
        </div>
    </div>
</body>
</html>