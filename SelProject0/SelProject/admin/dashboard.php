<?php
/**
 * Admin Dashboard
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Admin Dashboard';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$students = $db->selectCollection('students');
$teachers = $db->selectCollection('teachers');
$courses = $db->selectCollection('courses');
$cts = $db->selectCollection('class_tests');

// Count documents correctly
$total_students = $students->countDocuments([]);
$total_teachers = $teachers->countDocuments([]); // Filter by role
$total_courses = $courses->countDocuments([]);
$total_cts = $cts->countDocuments([]);

// Get recent activities
$recent_students = $students->find([], ['sort' => ['created_at' => -1], 'limit' => 5])->toArray();
$recent_cts = $cts->find([], ['sort' => ['created_at' => -1], 'limit' => 5])->toArray();
?>

<style>
    .dashboard-container {
        padding: 20px;
    }

    .dashboard-header {
        margin-bottom: 30px;
    }

    .dashboard-header h1 {
        font-size: 2em;
        color: #333;
        margin-bottom: 5px;
    }

    .dashboard-header p {
        color: #666;
        font-size: 1.1em;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        transform: translate(30%, -30%);
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
    }

    .stat-card.card-students {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .stat-card.card-teachers {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .stat-card.card-courses {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .stat-card.card-cts {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }

    .stat-card h4 {
        margin: 0 0 10px 0;
        font-size: 0.95em;
        font-weight: 500;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .stat-card .value {
        font-size: 3em;
        font-weight: 700;
        margin: 10px 0;
        position: relative;
        z-index: 1;
    }

    .stat-card .icon {
        font-size: 2.5em;
        opacity: 0.3;
        position: absolute;
        bottom: 15px;
        right: 20px;
    }

    .stat-card a {
        color: white;
        text-decoration: none;
        font-size: 0.9em;
        opacity: 0.9;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 10px;
        position: relative;
        z-index: 1;
    }

    .stat-card a:hover {
        opacity: 1;
        text-decoration: underline;
    }

    .activity-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .activity-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .activity-card h3 {
        margin: 0 0 20px 0;
        color: #667eea;
        font-size: 1.3em;
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e0e0e0;
    }

    .activity-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .activity-item {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: background 0.2s ease;
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-item:hover {
        background: #f8f9fa;
        border-radius: 5px;
    }

    .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2em;
        flex-shrink: 0;
    }

    .activity-icon.icon-student {
        background: #e3f2fd;
        color: #1976d2;
    }

    .activity-icon.icon-ct {
        background: #f3e5f5;
        color: #7b1fa2;
    }

    .activity-info {
        flex: 1;
    }

    .activity-info strong {
        display: block;
        color: #333;
        margin-bottom: 3px;
    }

    .activity-info small {
        color: #999;
        font-size: 0.85em;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        color: #999;
    }

    .empty-state-icon {
        font-size: 3em;
        margin-bottom: 15px;
        opacity: 0.5;
    }

    .quick-actions {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    .quick-actions h3 {
        margin: 0 0 20px 0;
        color: #667eea;
        font-size: 1.3em;
    }

    .actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }

    .action-btn {
        padding: 15px 20px;
        background: #f8f9fa;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        text-decoration: none;
        color: #333;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s ease;
    }

    .action-btn:hover {
        background: #667eea;
        color: white;
        border-color: #667eea;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .action-btn span {
        font-size: 1.5em;
    }
</style>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>📊 Admin Dashboard</h1>
        <p>Welcome back! Here's what's happening with your system today.</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card card-students">
            <h4>Total Students</h4>
            <div class="value"><?php echo $total_students; ?></div>
            <div class="icon">👥</div>
            <a href="manage_students.php">View All Students →</a>
        </div>

        <div class="stat-card card-teachers">
            <h4>Total Teachers</h4>
            <div class="value"><?php echo $total_teachers; ?></div>
            <div class="icon">👨‍🏫</div>
            <a href="manage_teachers.php">View All Teachers →</a>
        </div>

        <div class="stat-card card-courses">
            <h4>Total Courses</h4>
            <div class="value"><?php echo $total_courses; ?></div>
            <div class="icon">📚</div>
            <a href="manage_courses.php">View All Courses →</a>
        </div>

        <div class="stat-card card-cts">
            <h4>Total CTs</h4>
            <div class="value"><?php echo $total_cts; ?></div>
            <div class="icon">📝</div>
            <a href="schedule_ct.php">Schedule New CT →</a>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h3>⚡ Quick Actions</h3>
        <div class="actions-grid">
            <a href="add_student.php" class="action-btn">
                <span>➕</span>
                <span>Add Student</span>
            </a>
            <a href="add_teacher.php" class="action-btn">
                <span>➕</span>
                <span>Add Teacher</span>
            </a>
            <a href="add_course.php" class="action-btn">
                <span>➕</span>
                <span>Add Course</span>
            </a>
            <a href="schedule_ct.php" class="action-btn">
                <span>📅</span>
                <span>Schedule CT</span>
            </a>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="activity-section">
        <!-- Recent Students -->
        <div class="activity-card">
            <h3>👥 Recent Students</h3>
            <?php if (empty($recent_students)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <p>No students registered yet</p>
                </div>
            <?php else: ?>
                <ul class="activity-list">
                    <?php foreach ($recent_students as $student): ?>
                        <li class="activity-item">
                            <div class="activity-icon icon-student">👤</div>
                            <div class="activity-info">
                                <strong><?php echo htmlspecialchars($student['name'] ?? 'Unknown'); ?></strong>
                                <small>
                                    ID: <?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?> • 
                                    <?php 
                                    if (isset($student['created_at'])) {
                                        echo $student['created_at']->toDateTime()->format('M d, Y');
                                    } else {
                                        echo 'Recently added';
                                    }
                                    ?>
                                </small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Recent CTs -->
        <div class="activity-card">
            <h3>📝 Recent Class Tests</h3>
            <?php if (empty($recent_cts)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <p>No class tests scheduled yet</p>
                </div>
            <?php else: ?>
                <ul class="activity-list">
                    <?php foreach ($recent_cts as $ct): ?>
                        <li class="activity-item">
                            <div class="activity-icon icon-ct">📄</div>
                            <div class="activity-info">
                                <strong><?php echo htmlspecialchars($ct['title'] ?? 'Untitled CT'); ?></strong>
                                <small>
                                    <?php 
                                    if (isset($ct['scheduled_date'])) {
                                        echo $ct['scheduled_date']->toDateTime()->format('M d, Y');
                                    } else {
                                        echo 'Date not set';
                                    }
                                    ?> • 
                                    Status: <?php echo htmlspecialchars($ct['status'] ?? 'draft'); ?>
                                </small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>