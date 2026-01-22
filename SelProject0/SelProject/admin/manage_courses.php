<?php
/**
 * Admin - Manage Courses
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Manage Courses';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');

// Get all courses with their sections
$courses = iterator_to_array($coursesColl->find([], ['sort' => ['code' => 1]]));

// Get sections count for each course
$coursesData = [];
foreach ($courses as $course) {
    $sectionsCount = $sectionsColl->countDocuments(['course_code' => $course['code']]);
    $sections = iterator_to_array($sectionsColl->find(['course_code' => $course['code']], ['sort' => ['name' => 1]]));
    
    $coursesData[] = [
        'course' => $course,
        'sections_count' => $sectionsCount,
        'sections' => $sections
    ];
}

$message = '';
$message_type = '';

// Check for messages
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

    .courses-grid {
        display: grid;
        gap: 20px;
    }

    .course-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .course-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    .course-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
    }

    .course-code {
        font-size: 1.8em;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .course-name {
        font-size: 1.2em;
        opacity: 0.95;
        margin-bottom: 15px;
    }

    .course-meta {
        display: flex;
        gap: 20px;
        font-size: 0.9em;
        opacity: 0.9;
    }

    .course-body {
        padding: 25px;
    }

    .info-row {
        display: grid;
        grid-template-columns: 150px 1fr;
        gap: 15px;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }

    .info-row:last-child {
        border-bottom: none;
    }

    .info-label {
        font-weight: 600;
        color: #666;
    }

    .info-value {
        color: #333;
    }

    .sections-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        margin-bottom: 15px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 5px;
    }

    .sections-header h4 {
        margin: 0;
        color: #667eea;
        font-size: 1.1em;
    }

    .btn-add-section {
        background: #28a745;
        color: white;
        padding: 8px 16px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        font-size: 0.9em;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.3s ease;
    }

    .btn-add-section:hover {
        background: #218838;
    }

    .sections-list {
        display: grid;
        gap: 10px;
    }

    .section-item {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-left: 4px solid #667eea;
    }

    .section-info h5 {
        margin: 0 0 5px 0;
        color: #333;
        font-size: 1em;
    }

    .section-info p {
        margin: 3px 0;
        color: #666;
        font-size: 0.9em;
    }

    .section-actions {
        display: flex;
        gap: 8px;
    }

    .btn-edit {
        background: #ffc107;
        color: #000;
        padding: 6px 12px;
        border: none;
        border-radius: 4px;
        font-weight: 600;
        font-size: 0.85em;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.3s ease;
    }

    .btn-edit:hover {
        background: #e0a800;
    }

    .btn-delete {
        background: #dc3545;
        color: white;
        padding: 6px 12px;
        border: none;
        border-radius: 4px;
        font-weight: 600;
        font-size: 0.85em;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .btn-delete:hover {
        background: #c82333;
    }

    .course-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 2px solid #eee;
    }

    .no-data {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 10px;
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

    .no-sections {
        text-align: center;
        padding: 30px;
        color: #999;
        font-style: italic;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.85em;
        font-weight: 600;
    }

    .badge-status {
        background: #d4edda;
        color: #155724;
    }

    .badge-count {
        background: #e7f3ff;
        color: #004085;
    }
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="container">
    <div class="page-header">
        <div class="page-title">
            📚 Manage Courses
        </div>
        <a href="add_course.php" class="btn-add">
            ➕ Add New Course
        </a>
    </div>

    <?php if (empty($coursesData)): ?>
        <div class="no-data">
            <div class="no-data-icon">📚</div>
            <div class="no-data-title">No Courses Found</div>
            <div class="no-data-description">
                Get started by adding your first course to the system.
            </div>
            <a href="add_course.php" class="btn-add" style="margin-top: 20px;">
                ➕ Add First Course
            </a>
        </div>
    <?php else: ?>
        <div class="courses-grid">
            <?php foreach ($coursesData as $data): 
                $course = $data['course'];
                $sections = $data['sections'];
                $sectionsCount = $data['sections_count'];
            ?>
                <div class="course-card">
                    <div class="course-header">
                        <div class="course-code"><?php echo htmlspecialchars($course['code']); ?></div>
                        <div class="course-name"><?php echo htmlspecialchars($course['name']); ?></div>
                        <div class="course-meta">
                            <span>📊 Credits: <?php echo $course['credits'] ?? 'N/A'; ?></span>
                            <span>🏢 Sections: <?php echo $sectionsCount; ?></span>
                            <span class="badge badge-status"><?php echo ucfirst($course['status'] ?? 'active'); ?></span>
                        </div>
                    </div>
                    
                    <div class="course-body">
                        <?php if (!empty($course['description'])): ?>
                            <div class="info-row">
                                <div class="info-label">Description:</div>
                                <div class="info-value"><?php echo htmlspecialchars($course['description']); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($course['department'])): ?>
                            <div class="info-row">
                                <div class="info-label">Department:</div>
                                <div class="info-value"><?php echo htmlspecialchars($course['department']); ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Sections -->
                        <div class="sections-header">
                            <h4>📋 Sections (<?php echo $sectionsCount; ?>)</h4>
                            <a href="add_section.php?course_id=<?php echo (string)$course['_id']; ?>" class="btn-add-section">
                                ➕ Add Section
                            </a>
                        </div>

                        <?php if (empty($sections)): ?>
                            <div class="no-sections">
                                No sections created yet. Click "Add Section" to create one.
                            </div>
                        <?php else: ?>
                            <div class="sections-list">
                                <?php foreach ($sections as $section): ?>
                                    <div class="section-item">
                                        <div class="section-info">
                                            <h5>🏢 Section <?php echo htmlspecialchars($section['name'] ?? 'N/A'); ?></h5>
                                            <?php if (!empty($section['schedule'])): ?>
                                                <p>📅 <?php echo htmlspecialchars($section['schedule']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($section['room'])): ?>
                                                <p>🚪 Room: <?php echo htmlspecialchars($section['room']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($section['teacher_id'])): ?>
                                                <p>👨‍🏫 Teacher ID: <?php echo htmlspecialchars($section['teacher_id']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="section-actions">
                                            <a href="edit_section.php?id=<?php echo (string)$section['_id']; ?>" class="btn-edit">✏️ Edit</a>
                                            <form method="POST" action="delete_section.php" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this section?');">
                                                <input type="hidden" name="section_id" value="<?php echo (string)$section['_id']; ?>">
                                                <input type="hidden" name="course_id" value="<?php echo (string)$course['_id']; ?>">
                                                <button type="submit" class="btn-delete">🗑️ Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="course-actions">
                            <a href="edit_course.php?id=<?php echo (string)$course['_id']; ?>" class="btn-edit" style="flex: 1; text-align: center;">
                                ✏️ Edit Course
                            </a>
                            <form method="POST" action="delete_course.php" style="flex: 1; display: inline;" onsubmit="return confirm('Are you sure you want to delete this course and all its sections?');">
                                <input type="hidden" name="course_id" value="<?php echo (string)$course['_id']; ?>">
                                <button type="submit" class="btn-delete" style="width: 100%;">🗑️ Delete Course</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>