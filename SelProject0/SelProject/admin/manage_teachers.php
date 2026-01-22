<?php
/**
 * Admin - Manage Teachers
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Manage Teachers';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');

// Get all teachers
$teachersCursor = $usersColl->find(['role' => 'teacher']);
$teachers = iterator_to_array($teachersCursor);

// Get all courses for reference
$coursesCursor = $coursesColl->find([]);
$courses = iterator_to_array($coursesCursor);
$coursesById = [];
foreach ($courses as $course) {
    $coursesById[(string)$course['_id']] = $course;
}

// Get all sections for reference
$sectionsCursor = $sectionsColl->find([]);
$sections = iterator_to_array($sectionsCursor);
$sectionsById = [];
foreach ($sections as $section) {
    $sectionsById[(string)$section['_id']] = $section;
}

$message = '';
$message_type = '';

// Check for messages from redirects
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'] ?? 'success';
    unset($_SESSION['message'], $_SESSION['message_type']);
}
?>

<style>
    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 20px;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #eee;
    }

    .page-title {
        font-size: 2em;
        font-weight: 600;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn-add {
        background: #667eea;
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background 0.3s ease;
    }

    .btn-add:hover {
        background: #5568d3;
    }

    .alert {
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .teachers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 20px;
    }

    .teacher-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .teacher-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    .teacher-card-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .teacher-avatar {
        width: 60px;
        height: 60px;
        background: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2em;
    }

    .teacher-info {
        flex: 1;
    }

    .teacher-name {
        font-size: 1.2em;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .teacher-email {
        font-size: 0.9em;
        opacity: 0.9;
    }

    .teacher-card-body {
        padding: 20px;
    }

    .info-row {
        margin-bottom: 15px;
    }

    .info-label {
        font-size: 0.85em;
        color: #999;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
    }

    .info-value {
        color: #333;
        font-weight: 500;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.85em;
        margin-right: 5px;
        margin-bottom: 5px;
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

    .teacher-actions {
        display: flex;
        gap: 10px;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }

    .btn-edit {
        flex: 1;
        background: #667eea;
        color: white;
        padding: 8px 16px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        text-align: center;
        transition: background 0.3s ease;
    }

    .btn-edit:hover {
        background: #5568d3;
    }

    .btn-delete {
        flex: 1;
        background: #dc3545;
        color: white;
        padding: 8px 16px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .btn-delete:hover {
        background: #c82333;
    }

    .no-data {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .no-data-icon {
        font-size: 4em;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    .no-data-title {
        font-size: 1.5em;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .no-data-description {
        color: #666;
        margin-bottom: 20px;
    }
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="container">
    <div class="page-header">
        <div class="page-title">
            👨‍🏫 Manage Teachers
        </div>
        <a href="add_teacher.php" class="btn-add">
            ➕ Add New Teacher
        </a>
    </div>

    <?php if (empty($teachers)): ?>
        <div class="no-data">
            <div class="no-data-icon">👨‍🏫</div>
            <div class="no-data-title">No Teachers Found</div>
            <div class="no-data-description">
                Get started by adding your first teacher to the system.
            </div>
            <a href="add_teacher.php" class="btn-add">
                ➕ Add First Teacher
            </a>
        </div>
    <?php else: ?>
        <div class="teachers-grid">
            <?php foreach ($teachers as $teacher): 
                $teacher_id = (string)$teacher['_id'];
                $assigned_courses = $teacher['assigned_courses'] ?? [];
                $assigned_sections = $teacher['assigned_sections'] ?? [];
                $status = $teacher['status'] ?? 'active';
                $password_set = $teacher['password_set'] ?? false;
            ?>
                <div class="teacher-card">
                    <div class="teacher-card-header">
                        <div class="teacher-avatar">👨‍🏫</div>
                        <div class="teacher-info">
                            <div class="teacher-name"><?php echo htmlspecialchars($teacher['name']); ?></div>
                            <div class="teacher-email">📧 <?php echo htmlspecialchars($teacher['email']); ?></div>
                        </div>
                    </div>
                    <div class="teacher-card-body">
                        <div class="info-row">
                            <div class="info-label">Department</div>
                            <div class="info-value"><?php echo htmlspecialchars($teacher['department'] ?? 'N/A'); ?></div>
                        </div>

                        <div class="info-row">
                            <div class="info-label">Status</div>
                            <div class="info-value">
                                <span class="badge badge-status <?php echo $status === 'active' ? '' : 'inactive'; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                                <?php if (!$password_set): ?>
                                    <span class="badge" style="background: #fff3cd; color: #856404;">
                                        🔐 Password Not Set
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="info-row">
                            <div class="info-label">Assigned Courses (<?php echo count($assigned_courses); ?>)</div>
                            <div class="info-value">
                                <?php if (empty($assigned_courses)): ?>
                                    <span style="color: #999;">No courses assigned</span>
                                <?php else: ?>
                                    <?php foreach ($assigned_courses as $course_id): 
                                        $course_id_str = (string)$course_id;
                                        $course = $coursesById[$course_id_str] ?? null;
                                        if ($course):
                                    ?>
                                        <span class="badge badge-course">
                                            📚 <?php echo htmlspecialchars($course['code']); ?>
                                        </span>
                                    <?php endif; endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="info-row">
                            <div class="info-label">Assigned Sections (<?php echo count($assigned_sections); ?>)</div>
                            <div class="info-value">
                                <?php if (empty($assigned_sections)): ?>
                                    <span style="color: #999;">No sections assigned</span>
                                <?php else: ?>
                                    <?php foreach ($assigned_sections as $section_id): 
                                        $section_id_str = (string)$section_id;
                                        $section = $sectionsById[$section_id_str] ?? null;
                                        if ($section):
                                            $section_course = $coursesById[(string)$section['course_id']] ?? null;
                                    ?>
                                        <span class="badge badge-section">
                                            🏢 <?php echo $section_course ? htmlspecialchars($section_course['code']) : ''; ?>-<?php echo htmlspecialchars($section['name']); ?>
                                        </span>
                                    <?php endif; endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="teacher-actions">
                             <a href="view_teacher.php?id=<?php echo $teacher_id; ?>" class="btn-edit" style="background: #28a745;">📋 Manage</a>
                            <a href="edit_teacher.php?id=<?php echo $teacher_id; ?>" class="btn-edit">✏️ Edit</a>
                            <form method="POST" action="delete_teacher.php" style="flex: 1; display: inline;" onsubmit="return confirm('Are you sure you want to delete this teacher?');">
                                <input type="hidden" name="teacher_id" value="<?php echo $teacher_id; ?>">
                                <button type="submit" class="btn-delete">🗑️ Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>