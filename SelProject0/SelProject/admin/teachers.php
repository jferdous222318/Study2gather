<?php
/**
 * Manage Teachers - Updated to use Courses instead of Subjects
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

$message = '';
$message_type = '';

// Get all teachers (from users collection with role='teacher', exclude soft deleted)
$teachersCursor = $usersColl->find(['role' => 'teacher', 'status' => ['$ne' => 'deleted']]);
$teachers = iterator_to_array($teachersCursor);

// Get courses and sections for reference
$courses = iterator_to_array($coursesColl->find([]));
$sections = iterator_to_array($sectionsColl->find([]));

$coursesMap = [];
foreach ($courses as $c) {
    $coursesMap[(string)$c['_id']] = $c;
}

$sectionsMap = [];
foreach ($sections as $s) {
    $sectionsMap[(string)$s['_id']] = $s;
}
?>

<style>
    .manage-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
    }

    .manage-header h1 {
        margin: 0;
    }

    .btn-add-teacher {
        background: #28a745;
        color: white;
        padding: 12px 25px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.3s ease;
        display: inline-block;
    }

    .btn-add-teacher:hover {
        background: #218838;
    }

    .teachers-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 30px;
    }

    .teachers-table th {
        background: #667eea;
        color: white;
        padding: 15px;
        text-align: left;
        font-weight: 600;
    }

    .teachers-table td {
        padding: 15px;
        border-bottom: 1px solid #eee;
    }

    .teachers-table tr:hover {
        background: #f8f9fa;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 600;
    }

    .status-active {
        background: #d4edda;
        color: #155724;
    }

    .status-inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .courses-list, .sections-list {
        font-size: 0.9em;
        max-width: 300px;
    }

    .course-tag, .section-tag {
        display: inline-block;
        background: #e7f3ff;
        color: #004085;
        padding: 4px 8px;
        border-radius: 4px;
        margin: 2px 4px 2px 0;
        font-size: 0.85em;
    }

    .section-tag {
        background: #fff3cd;
        color: #856404;
    }

    .actions-cell {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .btn-sm {
        padding: 8px 12px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 0.9em;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s ease;
    }

    .btn-edit {
        background: #007bff;
        color: white;
    }

    .btn-edit:hover {
        background: #0056b3;
    }

    .btn-assign {
        background: #17a2b8;
        color: white;
    }

    .btn-assign:hover {
        background: #117a8b;
    }

    .btn-delete {
        background: #dc3545;
        color: white;
    }

    .btn-delete:hover {
        background: #c82333;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #999;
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
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="manage-header">
    <h1>👨‍🏫 Manage Teachers</h1>
    <a href="add_teacher.php" class="btn-add-teacher">+ Add New Teacher</a>
</div>

<?php if (empty($teachers)): ?>
    <div class="empty-state">
        <h3>No teachers found</h3>
        <p>Start by adding a new teacher to manage courses and sections.</p>
        <a href="add_teacher.php" class="btn-add-teacher" style="margin-top: 15px;">+ Add Teacher</a>
    </div>
<?php else: ?>
    <table class="teachers-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Courses</th>
                <th>Sections</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($teachers as $teacher): 
                $status = $teacher['status'] ?? 'active';
                $courses = $teacher['assigned_courses'] ?? [];
                $sections = $teacher['assigned_sections'] ?? [];
                $teacherId = (string)$teacher['_id'];
            ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($teacher['name'] ?? ''); ?></strong>
                    </td>
                    <td><?php echo htmlspecialchars($teacher['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($teacher['department'] ?? 'N/A'); ?></td>
                    <td>
                        <div class="courses-list">
                            <?php if (empty($courses)): ?>
                                <span style="color: #999;">Not assigned</span>
                            <?php else: ?>
                                <?php foreach ($courses as $course_id): 
                                    $courseIdStr = (string)$course_id;
                                    $course = $coursesMap[$courseIdStr] ?? null;
                                    if ($course):
                                ?>
                                    <span class="course-tag"><?php echo htmlspecialchars($course['code']); ?></span>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div class="sections-list">
                            <?php if (empty($sections)): ?>
                                <span style="color: #999;">Not assigned</span>
                            <?php else: ?>
                                <?php foreach ($sections as $section_id): 
                                    $sectionIdStr = (string)$section_id;
                                    $section = $sectionsMap[$sectionIdStr] ?? null;
                                    if ($section):
                                        $courseName = $coursesMap[(string)$section['course_id']]['code'] ?? '?';
                                ?>
                                    <span class="section-tag"><?php echo htmlspecialchars($courseName); ?> - Sec <?php echo htmlspecialchars($section['name']); ?></span>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $status; ?>">
                            <?php echo ucfirst($status); ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions-cell">
                            <a href="edit_teacher.php?id=<?php echo $teacherId; ?>" class="btn-sm btn-edit">Edit</a>
                            <a href="assign_teacher.php?id=<?php echo $teacherId; ?>" class="btn-sm btn-assign">Assign</a>
                            <a href="manage_teacher.php?id=<?php echo $teacherId; ?>" class="btn-sm btn-edit">Manage</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
