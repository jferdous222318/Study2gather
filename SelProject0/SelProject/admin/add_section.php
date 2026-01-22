<?php
/**
 * Admin - Add Section
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Add Section';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');

$course_id = $_GET['course_id'] ?? null;
$course = null;

if ($course_id) {
    $course = $coursesColl->findOne(['_id' => new MongoDB\BSON\ObjectId($course_id)]);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $name = trim($_POST['name']);
    $schedule = trim($_POST['schedule']);
    $room = trim($_POST['room']);
    $capacity = intval($_POST['capacity']);

    if (empty($course_id) || empty($name)) {
        $error = 'Course and section name are required.';
    } else {
        $course = $coursesColl->findOne(['_id' => new MongoDB\BSON\ObjectId($course_id)]);
        
        if (!$course) {
            $error = 'Course not found.';
        } else {
            $sectionsColl->insertOne([
                'course_id' => new MongoDB\BSON\ObjectId($course_id),
                'course_code' => $course['code'],
                'name' => $name,
                'schedule' => $schedule ?: null,
                'room' => $room ?: null,
                'capacity' => $capacity > 0 ? $capacity : 40,
                'teacher_id' => null,
                'status' => 'active',
                'created_at' => new MongoDB\BSON\UTCDateTime(),
                'created_by' => $_SESSION['user_id']
            ]);

            $_SESSION['message'] = 'Section added successfully!';
            $_SESSION['message_type'] = 'success';
            header('Location: manage_courses.php');
            exit;
        }
    }
}

$allCourses = iterator_to_array($coursesColl->find([], ['sort' => ['code' => 1]]));
?>

<style>
    .form-container {
        max-width: 700px;
        margin: 40px auto;
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .form-header {
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #eee;
    }

    .form-title {
        font-size: 1.8em;
        font-weight: 600;
        color: #333;
        margin: 0;
    }

    .course-info {
        background: #e7f3ff;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        border-left: 4px solid #667eea;
    }

    .course-info h3 {
        margin: 0 0 5px 0;
        color: #667eea;
    }

    .course-info p {
        margin: 0;
        color: #666;
    }

    .form-group {
        margin-bottom: 20px;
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

    .form-group small {
        display: block;
        margin-top: 5px;
        color: #666;
        font-size: 0.85em;
    }

    .required {
        color: #dc3545;
    }

    .btn-container {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn {
        flex: 1;
        padding: 12px 24px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s ease;
        text-decoration: none;
        text-align: center;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
</style>

<div class="form-container">
    <div class="form-header">
        <h1 class="form-title">➕ Add New Section</h1>
    </div>

    <?php if ($error): ?>
        <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($course): ?>
        <div class="course-info">
            <h3>📚 <?php echo htmlspecialchars($course['code']); ?></h3>
            <p><?php echo htmlspecialchars($course['name']); ?></p>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($course_id ?? ''); ?>">

        <?php if (!$course): ?>
            <div class="form-group">
                <label>Select Course <span class="required">*</span></label>
                <select name="course_id" required>
                    <option value="">-- Select a Course --</option>
                    <?php foreach ($allCourses as $c): ?>
                        <option value="<?php echo (string)$c['_id']; ?>" <?php echo ($_POST['course_id'] ?? '') == (string)$c['_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['code'] . ' - ' . $c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label>Section Name <span class="required">*</span></label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="e.g., A, B, C, or Section 1">
            <small>Usually a letter (A, B, C) or number (1, 2, 3)</small>
        </div>

        <div class="form-group">
            <label>Schedule</label>
            <input type="text" name="schedule" value="<?php echo htmlspecialchars($_POST['schedule'] ?? ''); ?>" placeholder="e.g., Mon/Wed 10:00-11:30 AM">
            <small>Days and time for this section</small>
        </div>

        <div class="form-group">
            <label>Room</label>
            <input type="text" name="room" value="<?php echo htmlspecialchars($_POST['room'] ?? ''); ?>" placeholder="e.g., Room 301, Lab A">
        </div>

        <div class="form-group">
            <label>Capacity</label>
            <input type="number" name="capacity" min="1" value="<?php echo htmlspecialchars($_POST['capacity'] ?? '40'); ?>" placeholder="40">
            <small>Maximum number of students (default: 40)</small>
        </div>

        <div class="btn-container">
            <a href="manage_courses.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Add Section</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>