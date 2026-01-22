<?php
/**
 * Admin - View Teacher Details
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Teacher Details';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');

// Get teacher ID
$teacher_id = $_GET['id'] ?? '';
if (!$teacher_id) {
    header('Location: manage_teachers.php');
    exit;
}

try {
    $teacher = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($teacher_id), 'role' => 'teacher']);
    if (!$teacher) {
        $_SESSION['message'] = 'Teacher not found';
        $_SESSION['message_type'] = 'error';
        header('Location: manage_teachers.php');
        exit;
    }
} catch (Exception $e) {
    $_SESSION['message'] = 'Invalid teacher ID';
    $_SESSION['message_type'] = 'error';
    header('Location: manage_teachers.php');
    exit;
}

// Get courses and sections
$coursesCursor = $coursesColl->find([]);
$courses = iterator_to_array($coursesCursor);
$coursesById = [];
foreach ($courses as $course) {
    $coursesById[(string)$course['_id']] = $course;
}

$sectionsCursor = $sectionsColl->find([]);
$sections = iterator_to_array($sectionsCursor);
$sectionsById = [];
foreach ($sections as $section) {
    $sectionsById[(string)$section['_id']] = $section;
}

$assigned_courses = iterator_to_array($teacher['assigned_courses'] ?? []);
$assigned_sections = iterator_to_array($teacher['assigned_sections'] ?? []);
?>

<style>
    .container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 20px;
    }

    .back-link {
        display: inline-block;
        margin-bottom: 20px;
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
    }

    .back-link:hover {
        text-decoration: underline;
    }

    .teacher-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 40px;
        border-radius: 10px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 30px;
    }

    .teacher-avatar {
        width: 100px;
        height: 100px;
        background: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3em;
    }

    .teacher-details h1 {
        margin: 0 0 10px 0;
        font-size: 2em;
    }

    .teacher-email {
        opacity: 0.9;
        font-size: 1.1em;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .info-card {
        background: white;
        border-radius: 10px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .info-card-title {
        font-size: 1.2em;
        font-weight: 600;
        color: #667eea;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-item {
        padding: 10px 0;
        border-bottom: 1px solid #eee;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .info-label {
        font-weight: 600;
        color: #666;
        margin-bottom: 5px;
        font-size: 0.9em;
    }

    .info-value {
        color: #333;
        font-size: 1em;
    }

    .badge {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 15px;
        font-size: 0.9em;
        margin-right: 8px;
        margin-bottom: 8px;
    }

    .badge-course {
        background: #e7f3ff;
        color: #004085;
    }

    .badge-section {
        background: #d4edda;
        color: #155724;
    }

    .badge-status {
        background: #d4edda;
        color: #155724;
    }

    .badge-status.inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .action-buttons {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .btn {
        padding: 12px 24px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
    }

    .btn-success {
        background: #28a745;
        color: white;
    }

    .btn-success:hover {
        background: #218838;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .empty-message {
        color: #999;
        font-style: italic;
    }
</style>

<div class="container">
    <a href="manage_teachers.php" class="back-link">← Back to Teachers</a>

    <div class="teacher-header">
        <div class="teacher-avatar">👨‍🏫</div>
        <div class="teacher-details">
            <h1><?php echo htmlspecialchars($teacher['name']); ?></h1>
            <div class="teacher-email">📧 <?php echo htmlspecialchars($teacher['email']); ?></div>
        </div>
    </div>

    <div class="info-grid">
        <!-- Basic Information Card -->
        <div class="info-card">
            <div class="info-card-title">ℹ️ Basic Information</div>
            <div class="info-item">
                <div class="info-label">Department</div>
                <div class="info-value"><?php echo htmlspecialchars($teacher['department'] ?? 'Not specified'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Status</div>
                <div class="info-value">
                    <span class="badge badge-status <?php echo ($teacher['status'] ?? 'active') === 'active' ? '' : 'inactive'; ?>">
                        <?php echo ucfirst($teacher['status'] ?? 'Active'); ?>
                    </span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">Password Set</div>
                <div class="info-value">
                    <?php echo ($teacher['password_set'] ?? false) ? '✅ Yes' : '❌ Not Yet'; ?>
                </div>
            </div>
        </div>

        <!-- Assigned Courses Card -->
        <div class="info-card">
            <div class="info-card-title">📚 Assigned Courses (<?php echo count($assigned_courses); ?>)</div>
            <div class="info-value">
                <?php if (empty($assigned_courses)): ?>
                    <p class="empty-message">No courses assigned yet</p>
                <?php else: ?>
                    <?php foreach ($assigned_courses as $course_id): 
                        $course = $coursesById[(string)$course_id] ?? null;
                        if ($course):
                    ?>
                        <span class="badge badge-course">
                            📖 <?php echo htmlspecialchars($course['code']); ?>
                        </span>
                    <?php endif; endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Assigned Sections Card -->
        <div class="info-card">
            <div class="info-card-title">🏢 Assigned Sections (<?php echo count($assigned_sections); ?>)</div>
            <div class="info-value">
                <?php if (empty($assigned_sections)): ?>
                    <p class="empty-message">No sections assigned yet</p>
                <?php else: ?>
                    <?php foreach ($assigned_sections as $section_id): 
                        $section = $sectionsById[(string)$section_id] ?? null;
                        if ($section):
                            $section_course = $coursesById[(string)$section['course_id']] ?? null;
                    ?>
                        <span class="badge badge-section">
                            🏛️ <?php echo $section_course ? htmlspecialchars($section_course['code']) : 'Unknown'; ?>-<?php echo htmlspecialchars($section['name']); ?>
                        </span>
                    <?php endif; endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="action-buttons">
        <a href="edit_teacher.php?id=<?php echo $teacher_id; ?>" class="btn btn-primary">✏️ Edit Teacher Info</a>
        <a href="assign_teacher.php?id=<?php echo $teacher_id; ?>" class="btn btn-success">📌 Assign Courses & Sections</a>
        <a href="manage_teachers.php" class="btn btn-secondary">← Back to List</a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>