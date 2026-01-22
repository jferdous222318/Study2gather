<?php
/**
 * Common Header
 */
Auth::requireLogin();
$current_role = $_SESSION['user_role'];
$user_name = $_SESSION['name'] ?? $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Dashboard'; ?> - Study2Gether System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <h2>Study2Gether</h2>
            <ul>
                <?php if ($current_role === 'admin'): ?>
                    <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="students.php">Manage Students</a></li>
                    <li><a href="manage_teachers.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'manage_teachers.php' ? 'active' : ''; ?>">Manage Teachers</a></li>
                    <li><a href="subjects.php">Manage Courses</a></li>
                    <li><a href="schedule_ct.php">Schedule CT</a></li>
                <?php elseif ($current_role === 'teacher'): ?>
                    <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="create_ct.php">Create CT</a></li>
                    <li><a href="my_cts.php">My CTs</a></li>
                    <li><a href="students.php">View Students</a></li>
                    <li><a href="analytics.php">Analytics</a></li>
                    <li><a href="change_password.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'change_password.php' ? 'active' : ''; ?>">🔐 Change Password</a></li>
                <?php elseif ($current_role === 'student'): ?>
                    <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="ct_schedule.php">CT Schedule</a></li>
                    <li><a href="my_results.php">My Results</a></li>
                    <li><a href="performance.php">Performance</a></li>
                    <li><a href="practice.php">Practice</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="main-content">
            <div class="header">
                <h1><?php echo $page_title ?? 'Dashboard'; ?></h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user_name); ?> (<?php echo ucfirst($current_role); ?>)</span>
                    <a href="../logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            <div class="content">