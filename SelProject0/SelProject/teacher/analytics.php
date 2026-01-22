<?php
/**
 * Analytics (Placeholder)
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Analytics';
require_once '../includes/header.php';
?>

<div class="card">
    <h3>Class-Level Analytics</h3>
    <p>This feature will provide:</p>
    <ul style="margin-left: 20px; margin-top: 15px;">
        <li>Average marks per CT</li>
        <li>Most weak topics across class</li>
        <li>Most difficult questions</li>
        <li>Students needing support</li>
        <li>Visual charts and graphs</li>
    </ul>
    <p style="margin-top: 20px; color: #666;">Coming soon...</p>
</div>

<?php require_once '../includes/footer.php'; ?>

