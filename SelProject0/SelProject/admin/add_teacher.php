<?php
/**
 * Admin - Add Teacher
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Add Teacher';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');

// Get all courses
$courses = iterator_to_array($coursesColl->find([], ['sort' => ['code' => 1]]));

// Get all sections grouped by course
$sections = iterator_to_array($sectionsColl->find([], ['sort' => ['course_code' => 1, 'name' => 1]]));

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $teacher_id = trim($_POST['teacher_id']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $assigned_courses = $_POST['assigned_courses'] ?? [];
    $assigned_sections = $_POST['assigned_sections'] ?? [];

    // Validation
    if (empty($name) || empty($email) || empty($teacher_id) || empty($password)) {
        $error = 'Name, email, teacher ID and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($usersColl->findOne(['email' => $email])) {
        $error = 'Email already exists.';
    } elseif ($usersColl->findOne(['teacher_id' => $teacher_id])) {
        $error = 'Teacher ID already exists.';
    } else {
        // Convert course and section IDs to ObjectId
        $courseObjectIds = array_map(function($id) {
            return new MongoDB\BSON\ObjectId($id);
        }, $assigned_courses);

        $sectionObjectIds = array_map(function($id) {
            return new MongoDB\BSON\ObjectId($id);
        }, $assigned_sections);

        // Insert new teacher
        $usersColl->insertOne([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'department' => $department ?: null,
            'teacher_id' => $teacher_id,
            'role' => 'teacher',
            'status' => 'active',
            'assigned_courses' => $courseObjectIds,
            'assigned_sections' => $sectionObjectIds,
            'password_set' => true,
            'must_change_password' => true,
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'created_by' => $_SESSION['user_id']
        ]);

        // Update sections to include teacher_id
        if (!empty($assigned_sections)) {
            foreach ($assigned_sections as $section_id) {
                $sectionsColl->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($section_id)],
                    ['$set' => ['teacher_id' => $teacher_id]]
                );
            }
        }

        $_SESSION['message'] = 'Teacher added successfully with assigned courses and sections!';
        $_SESSION['message_type'] = 'success';
        header('Location: manage_teachers.php');
        exit;
    }
}
?>

<style>
    .form-container {
        max-width: 800px;
        margin: 0 auto;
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

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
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

    .form-group small {
        display: block;
        margin-top: 5px;
        color: #666;
        font-size: 0.85em;
    }

    .required {
        color: #dc3545;
    }

    .checkbox-group {
        max-height: 300px;
        overflow-y: auto;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        padding: 15px;
        background: #f8f9fa;
    }

    .checkbox-item {
        padding: 10px;
        margin-bottom: 8px;
        background: white;
        border-radius: 5px;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: background 0.2s ease;
    }

    .checkbox-item:hover {
        background: #e7f3ff;
    }

    .checkbox-item input[type="checkbox"] {
        width: auto;
        margin: 0;
        cursor: pointer;
    }

    .checkbox-item label {
        margin: 0;
        cursor: pointer;
        flex: 1;
        font-weight: normal;
    }

    .course-badge {
        background: #667eea;
        color: white;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 0.8em;
        font-weight: 600;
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
        display: inline-block;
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

    .alert {
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .password-strength {
        margin-top: 5px;
        height: 4px;
        background: #e0e0e0;
        border-radius: 2px;
        overflow: hidden;
    }

    .password-strength-bar {
        height: 100%;
        transition: width 0.3s ease, background 0.3s ease;
    }

    .section-divider {
        margin: 30px 0;
        padding: 15px;
        background: #f8f9fa;
        border-left: 4px solid #667eea;
        border-radius: 5px;
    }

    .section-divider h3 {
        margin: 0;
        color: #667eea;
    }
</style>

<div class="form-container">
    <div class="form-header">
        <h1 class="form-title">➕ Add New Teacher</h1>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="section-divider">
            <h3>👤 Basic Information</h3>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Teacher ID <span class="required">*</span></label>
                <input type="text" name="teacher_id" required value="<?php echo htmlspecialchars($_POST['teacher_id'] ?? ''); ?>" placeholder="e.g., T001">
                <small>Unique identifier for the teacher</small>
            </div>

            <div class="form-group">
                <label>Full Name <span class="required">*</span></label>
                <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="e.g., John Doe">
            </div>

            <div class="form-group">
                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="e.g., john@example.com">
                <small>This will be used for login</small>
            </div>

            <div class="form-group">
                <label>Department</label>
                <input type="text" name="department" value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>" placeholder="e.g., Computer Science">
            </div>
        </div>

        <div class="section-divider">
            <h3>🔐 Password Setup</h3>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label>Initial Password <span class="required">*</span></label>
                <input type="password" name="password" id="password" required minlength="6" placeholder="Minimum 6 characters">
                <small>Teacher will be prompted to change this on first login</small>
                <div class="password-strength">
                    <div class="password-strength-bar" id="strength-bar"></div>
                </div>
            </div>

            <div class="form-group">
                <label>Confirm Password <span class="required">*</span></label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="Re-enter password">
            </div>
        </div>

        <div class="section-divider">
            <h3>📚 Course Assignment</h3>
        </div>

        <div class="form-group full-width">
            <label>Assign Courses (Optional)</label>
            <div class="checkbox-group">
                <?php if (empty($courses)): ?>
                    <p style="color: #999; text-align: center;">No courses available. Please add courses first.</p>
                <?php else: ?>
                    <?php foreach ($courses as $course): ?>
                        <div class="checkbox-item">
                            <input type="checkbox" 
                                   name="assigned_courses[]" 
                                   value="<?php echo (string)$course['_id']; ?>" 
                                   id="course_<?php echo (string)$course['_id']; ?>"
                                   <?php echo in_array((string)$course['_id'], $_POST['assigned_courses'] ?? []) ? 'checked' : ''; ?>>
                            <label for="course_<?php echo (string)$course['_id']; ?>">
                                <span class="course-badge"><?php echo htmlspecialchars($course['code']); ?></span>
                                <?php echo htmlspecialchars($course['name']); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <small>Select all courses this teacher will handle</small>
        </div>

        <div class="section-divider">
            <h3>🏢 Section Assignment</h3>
        </div>

        <div class="form-group full-width">
            <label>Assign Sections (Optional)</label>
            <div class="checkbox-group">
                <?php if (empty($sections)): ?>
                    <p style="color: #999; text-align: center;">No sections available. Please add sections first.</p>
                <?php else: ?>
                    <?php 
                    $groupedSections = [];
                    foreach ($sections as $section) {
                        $courseCode = $section['course_code'] ?? 'Unknown';
                        $groupedSections[$courseCode][] = $section;
                    }
                    ?>
                    <?php foreach ($groupedSections as $courseCode => $courseSections): ?>
                        <div style="margin-bottom: 15px;">
                            <strong style="color: #667eea; display: block; margin-bottom: 8px;">
                                📚 <?php echo htmlspecialchars($courseCode); ?>
                            </strong>
                            <?php foreach ($courseSections as $section): ?>
                                <div class="checkbox-item" style="margin-left: 20px;">
                                    <input type="checkbox" 
                                           name="assigned_sections[]" 
                                           value="<?php echo (string)$section['_id']; ?>" 
                                           id="section_<?php echo (string)$section['_id']; ?>"
                                           <?php echo in_array((string)$section['_id'], $_POST['assigned_sections'] ?? []) ? 'checked' : ''; ?>>
                                    <label for="section_<?php echo (string)$section['_id']; ?>">
                                   <?php echo htmlspecialchars($section['name'] ?? 'Unnamed Section'); ?>                                        <?php if (!empty($section['schedule'])): ?>
                                            <small style="color: #666;">
                                                (<?php echo htmlspecialchars($section['schedule']); ?>)
                                            </small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <small>Select all sections this teacher will teach</small>
        </div>

        <div class="btn-container">
            <a href="manage_teachers.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Add Teacher</button>
        </div>
    </form>
</div>

<script>
// Password strength indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('strength-bar');
    let strength = 0;

    if (password.length >= 6) strength += 25;
    if (password.length >= 10) strength += 25;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
    if (/\d/.test(password) && /[!@#$%^&*]/.test(password)) strength += 25;

    strengthBar.style.width = strength + '%';
    
    if (strength <= 25) {
        strengthBar.style.background = '#dc3545';
    } else if (strength <= 50) {
        strengthBar.style.background = '#ffc107';
    } else if (strength <= 75) {
        strengthBar.style.background = '#28a745';
    } else {
        strengthBar.style.background = '#007bff';
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>