<?php
/**
 * Admin - Manage Courses & Sections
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

$error = '';
$success = '';

// Handle Add Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_course') {
    $code = strtoupper(trim($_POST['code']));
    $name = trim($_POST['name']);
    $chapters = $_POST['chapters'] ?? [];

    if (empty($code) || empty($name)) {
        $error = 'Course code and name are required.';
    } elseif ($coursesColl->findOne(['code' => $code])) {
        $error = 'Course code already exists.';
    } else {
        // Process chapters
        $processedChapters = [];
        foreach ($chapters as $chapter) {
            if (!empty($chapter['name'])) {
                $topics = array_filter(array_map('trim', explode(',', $chapter['topics'] ?? '')));
                $processedChapters[] = [
                    'name' => trim($chapter['name']),
                    'topics' => $topics
                ];
            }
        }

        $coursesColl->insertOne([
            'code' => $code,
            'name' => $name,
            'chapters' => $processedChapters,
            'status' => 'active',
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'created_by' => $_SESSION['user_id']
        ]);

        $success = 'Course added successfully!';
        $_SESSION['message'] = $success;
        $_SESSION['message_type'] = 'success';
        header('Location: subjects.php');
        exit;
    }
}

// Handle Add Section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_section') {
    $course_code = trim($_POST['course_code']);
    $section_name = trim($_POST['section_name']);
    $schedule = trim($_POST['schedule']);
    $room = trim($_POST['room']);
    $capacity = intval($_POST['capacity']);

    if (empty($course_code) || empty($section_name)) {
        $error = 'Course code and section name are required.';
    } else {
        $course = $coursesColl->findOne(['code' => $course_code]);
        
        if (!$course) {
            $error = 'Course not found.';
        } else {
            // Check if section already exists
            $existingSection = $sectionsColl->findOne([
                'course_code' => $course_code,
                'name' => $section_name
            ]);

            if ($existingSection) {
                $error = 'Section already exists for this course.';
            } else {
                $sectionsColl->insertOne([
                    'course_id' => $course['_id'],
                    'course_code' => $course_code,
                    'name' => $section_name,
                    'schedule' => $schedule ?: null,
                    'room' => $room ?: null,
                    'capacity' => $capacity > 0 ? $capacity : 40,
                    'teacher_id' => null,
                    'status' => 'active',
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                    'created_by' => $_SESSION['user_id']
                ]);

                $success = 'Section added successfully!';
                $_SESSION['message'] = $success;
                $_SESSION['message_type'] = 'success';
                header('Location: subjects.php');
                exit;
            }
        }
    }
}

// Get all courses with sections
$courses = iterator_to_array($coursesColl->find([], ['sort' => ['code' => 1]]));
$coursesData = [];
foreach ($courses as $course) {
    $sections = iterator_to_array($sectionsColl->find(['course_code' => $course['code']], ['sort' => ['name' => 1]]));
    $coursesData[] = [
        'course' => $course,
        'sections' => $sections
    ];
}

// Check for session messages
if (isset($_SESSION['message'])) {
    $success = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>

<style>
    .container {
        max-width: 1400px;
        margin: 0 auto;
    }

    .section-header {
        background: white;
        padding: 25px;
        border-radius: 10px;
        margin-bottom: 30px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .section-header h2 {
        margin: 0 0 10px 0;
        color: #667eea;
        font-size: 1.8em;
    }

    .section-header p {
        margin: 0;
        color: #666;
    }

    .form-section {
        background: white;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 30px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .form-section h3 {
        margin: 0 0 20px 0;
        color: #333;
        font-size: 1.4em;
        padding-bottom: 15px;
        border-bottom: 2px solid #eee;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 1em;
        transition: border-color 0.3s ease;
        box-sizing: border-box;
    }

    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #667eea;
    }

    .chapter-group {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 15px;
        border-left: 4px solid #667eea;
    }

    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s ease;
        text-decoration: none;
        display: inline-block;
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
        font-size: 0.9em;
        padding: 8px 16px;
    }

    .btn-secondary:hover {
        background: #5a6268;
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

    .courses-section {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .course-card {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border-left: 4px solid #667eea;
    }

    .course-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
    }

    .course-title {
        font-size: 1.3em;
        font-weight: 600;
        color: #667eea;
        margin: 0 0 5px 0;
    }

    .course-code {
        background: #667eea;
        color: white;
        padding: 4px 12px;
        border-radius: 15px;
        font-size: 0.9em;
        font-weight: 600;
    }

    .sections-list {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 2px solid #dee2e6;
    }

    .sections-list h4 {
        margin: 0 0 10px 0;
        color: #495057;
        font-size: 1em;
    }

    .section-item {
        background: white;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .section-info {
        flex: 1;
    }

    .section-name {
        font-weight: 600;
        color: #333;
        margin-bottom: 4px;
    }

    .section-details {
        font-size: 0.85em;
        color: #666;
    }

    .chapters-list {
        margin-top: 10px;
    }

    .chapter-item {
        background: white;
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 8px;
    }

    .chapter-name {
        font-weight: 600;
        color: #495057;
        margin-bottom: 5px;
    }

    .topics-list {
        font-size: 0.9em;
        color: #666;
        margin-left: 15px;
    }

    .add-section-btn {
        margin-top: 10px;
    }
</style>

<div class="container">
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="section-header">
        <h2>📚 Manage Courses & Sections</h2>
        <p>Create and manage courses with chapters, topics, and sections</p>
    </div>

    <!-- Add New Course Form -->
    <div class="form-section">
        <h3>➕ Add New Course</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_course">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Course Code *</label>
                    <input type="text" name="code" required placeholder="e.g., CSE101" style="text-transform: uppercase;">
                </div>

                <div class="form-group">
                    <label>Course Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Introduction to Programming">
                </div>
            </div>

            <div class="form-group full-width">
                <label>Chapters & Topics</label>
                <div id="chapters-container">
                    <div class="chapter-group">
                        <input type="text" name="chapters[0][name]" placeholder="Chapter Name" style="margin-bottom: 10px;">
                        <input type="text" name="chapters[0][topics]" placeholder="Topics (comma-separated)">
                    </div>
                </div>
                <button type="button" onclick="addChapter()" class="btn btn-secondary">+ Add Chapter</button>
            </div>

            <button type="submit" class="btn btn-primary">Add Course</button>
        </form>
    </div>

    <!-- Add Section Form -->
    <div class="form-section">
        <h3>🏢 Add New Section</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_section">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Select Course *</label>
                    <select name="course_code" required>
                        <option value="">-- Select Course --</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo htmlspecialchars($course['code']); ?>">
                                <?php echo htmlspecialchars($course['code'] . ' - ' . $course['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Section Name *</label>
                    <input type="text" name="section_name" required placeholder="e.g., A, B, C">
                </div>

                <div class="form-group">
                    <label>Schedule</label>
                    <input type="text" name="schedule" placeholder="e.g., Mon/Wed 10:00-11:30 AM">
                </div>

                <div class="form-group">
                    <label>Room</label>
                    <input type="text" name="room" placeholder="e.g., Room 301">
                </div>

                <div class="form-group">
                    <label>Capacity</label>
                    <input type="number" name="capacity" min="1" value="40" placeholder="40">
                </div>
            </div>

            <button type="submit" class="btn btn-success">Add Section</button>
        </form>
    </div>

    <!-- All Courses List -->
    <div class="courses-section">
        <h3 style="margin-bottom: 25px; color: #333; font-size: 1.5em;">📋 All Courses</h3>

        <?php if (empty($coursesData)): ?>
            <p style="text-align: center; color: #999; padding: 40px;">No courses available. Add your first course above.</p>
        <?php else: ?>
            <?php foreach ($coursesData as $data): 
                $course = $data['course'];
                $sections = $data['sections'];
            ?>
                <div class="course-card">
                    <div class="course-header">
                        <div>
                            <h4 class="course-title"><?php echo htmlspecialchars($course['name']); ?></h4>
                            <span class="course-code"><?php echo htmlspecialchars($course['code']); ?></span>
                        </div>
                        <button class="btn btn-secondary" onclick="toggleSections('<?php echo (string)$course['_id']; ?>')">
                            👁️ View Details
                        </button>
                    </div>

                    <!-- Chapters -->
                    <?php if (!empty($course['chapters'])): ?>
                        <div class="chapters-list" id="details-<?php echo (string)$course['_id']; ?>" style="display: none;">
                            <h4 style="margin: 15px 0 10px 0; color: #495057;">📖 Chapters & Topics:</h4>
                            <?php foreach ($course['chapters'] as $chapter): ?>
                                <div class="chapter-item">
                                    <div class="chapter-name">📌 <?php echo htmlspecialchars($chapter['name']); ?></div>
                                    <?php if (!empty($chapter['topics'])): ?>
                                        <div class="topics-list">
                                            <?php foreach ($chapter['topics'] as $topic): ?>
                                                • <?php echo htmlspecialchars($topic); ?><br>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Sections -->
                    <div class="sections-list">
                        <h4>🏢 Sections (<?php echo count($sections); ?>):</h4>
                        <?php if (empty($sections)): ?>
                            <p style="color: #999; font-style: italic;">No sections created yet.</p>
                        <?php else: ?>
                            <?php foreach ($sections as $section): ?>
                                                          <div class="section-item">
                                    <div class="section-info">
                                        <div class="section-name">Section <?php echo htmlspecialchars($section['name'] ?? 'Unnamed'); ?></div>
                                        <div class="section-details">
                                            <?php if (!empty($section['schedule'])): ?>
                                                📅 <?php echo htmlspecialchars($section['schedule']); ?> |
                                            <?php endif; ?>
                                            <?php if (!empty($section['room'])): ?>
                                                🚪 <?php echo htmlspecialchars($section['room']); ?> |
                                            <?php endif; ?>
                                            👥 Capacity: <?php echo $section['capacity'] ?? 40; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
let chapterCount = 1;

function addChapter() {
    const container = document.getElementById('chapters-container');
    const newChapter = document.createElement('div');
    newChapter.className = 'chapter-group';
    newChapter.innerHTML = `
        <input type="text" name="chapters[${chapterCount}][name]" placeholder="Chapter Name" style="margin-bottom: 10px;">
        <input type="text" name="chapters[${chapterCount}][topics]" placeholder="Topics (comma-separated)">
    `;
    container.appendChild(newChapter);
    chapterCount++;
}

function toggleSections(courseId) {
    const details = document.getElementById('details-' + courseId);
    if (details.style.display === 'none') {
        details.style.display = 'block';
    } else {
        details.style.display = 'none';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>