<?php
/**
 * Admin - Add Course
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Add Course';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$coursesColl = $db->selectCollection('courses');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code']));
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $credits = intval($_POST['credits']);
    $department = trim($_POST['department']);

    if (empty($code) || empty($name)) {
        $error = 'Course code and name are required.';
    } elseif ($coursesColl->findOne(['code' => $code])) {
        $error = 'Course code already exists.';
    } else {
        $coursesColl->insertOne([
            'code' => $code,
            'name' => $name,
            'description' => $description ?: null,
            'credits' => $credits > 0 ? $credits : 3,
            'department' => $department ?: null,
            'status' => 'active',
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'created_by' => $_SESSION['user_id']
        ]);

        $_SESSION['message'] = 'Course added successfully!';
        $_SESSION['message_type'] = 'success';
        header('Location: manage_courses.php');
        exit;
    }
}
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
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 1em;
        transition: border-color 0.3s ease;
        box-sizing: border-box;
        font-family: inherit;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
        outline: none;
        border-color: #667eea;
    }

    .form-group textarea {
        min-height: 100px;
        resize: vertical;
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
        <h1 class="form-title">➕ Add New Course</h1>
    </div>

    <?php if ($error): ?>
        <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Course Code <span class="required">*</span></label>
            <input type="text" name="code" required value="<?php echo htmlspecialchars($_POST['code'] ?? ''); ?>" placeholder="e.g., CSE101" style="text-transform: uppercase;">
            <small>Unique identifier for the course (e.g., CSE101, ENG201)</small>
        </div>

        <div class="form-group">
            <label>Course Name <span class="required">*</span></label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="e.g., Introduction to Programming">
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" placeholder="Brief description of the course..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label>Credits</label>
            <input type="number" name="credits" min="1" max="10" value="<?php echo htmlspecialchars($_POST['credits'] ?? '3'); ?>" placeholder="3">
            <small>Number of credit hours (default: 3)</small>
        </div>

        <div class="form-group">
            <label>Department</label>
            <input type="text" name="department" value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>" placeholder="e.g., Computer Science">
        </div>

        <div class="btn-container">
            <a href="manage_courses.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Add Course</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>