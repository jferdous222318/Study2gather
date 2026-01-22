<?php
/**
 * Admin - Assign/Create Teacher and Assign Courses & Sections
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Assign Teacher';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$teachers = $db->selectCollection('teachers');
$courses = $db->selectCollection('courses');
$sections = $db->selectCollection('sections');

// Check if we're editing existing teacher or creating new one
$teacher_id = $_GET['id'] ?? null;
$teacher = null;
$is_new_teacher = false;

if ($teacher_id) {
    // Editing existing teacher
    try {
        $teacher = $teachers->findOne(['_id' => new MongoDB\BSON\ObjectId($teacher_id)]);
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
} else {
    // Creating new teacher
    $is_new_teacher = true;
}

// Get all courses
$all_courses = $courses->find()->toArray();

// Get all sections
$all_sections = $sections->find()->toArray();

// Group sections by course_id
$sections_by_course = [];
foreach ($all_sections as $section) {
    $course_id = $section['course_id'] ?? null;
    if ($course_id) {
        if (!isset($sections_by_course[$course_id])) {
            $sections_by_course[$course_id] = [];
        }
        $sections_by_course[$course_id][] = $section;
    }
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $teacher_username = trim($_POST['teacher_id'] ?? '');
    $selected_courses = $_POST['courses'] ?? [];
    $selected_sections = $_POST['sections'] ?? [];

    // Validate
    if ($is_new_teacher) {
        // Validation for new teacher
        if (!$name || !$email || !$department || !$teacher_username) {
            $message = 'All fields are required';
            $message_type = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Invalid email format';
            $message_type = 'error';
        } elseif (empty($selected_courses)) {
            $message = 'Please select at least one course';
            $message_type = 'error';
        } elseif (empty($selected_sections)) {
            $message = 'Please select at least one section';
            $message_type = 'error';
        } else {
            // Check if email or teacher_id already exists
            $existing = $teachers->findOne([
                '$or' => [
                    ['email' => $email],
                    ['teacher_id' => $teacher_username]
                ]
            ]);
            
            if ($existing) {
                $message = 'Email or Teacher ID already exists';
                $message_type = 'error';
            } else {
                try {
                    // Generate initial password
                    $initial_password = 'teacher' . rand(1000, 9999);
                    
                    // INSERT NEW TEACHER into database
                    $result = $teachers->insertOne([
                        'name' => $name,
                        'email' => $email,
                        'department' => $department,
                        'teacher_id' => $teacher_username,
                        'password' => password_hash($initial_password, PASSWORD_DEFAULT),
                        'role' => 'teacher',
                        'must_change_password' => true,
                        'assigned_courses' => $selected_courses,
                        'assigned_sections' => $selected_sections,
                        'created_at' => new MongoDB\BSON\UTCDateTime(),
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]);

                    $new_teacher_id = (string)$result->getInsertedId();

                    // Update sections with this teacher
                    foreach ($selected_sections as $section_id) {
                        $sections->updateOne(
                            ['_id' => new MongoDB\BSON\ObjectId($section_id)],
                            ['$set' => [
                                'teacher_id' => $teacher_username,
                                'teacher_name' => $name,
                                'updated_at' => new MongoDB\BSON\UTCDateTime()
                            ]]
                        );
                    }

                    // Store credentials to show to admin
                    $_SESSION['new_teacher_credentials'] = [
                        'name' => $name,
                        'teacher_id' => $teacher_username,
                        'password' => $initial_password
                    ];

                    $_SESSION['message'] = '✓ Teacher created and assigned successfully!';
                    $_SESSION['message_type'] = 'success';
                    header('Location: teacher_credentials.php');
                    exit;
                } catch (Exception $e) {
                    $message = 'Error creating teacher: ' . $e->getMessage();
                    $message_type = 'error';
                }
            }
        }
    } else {
        // Update existing teacher
        if (empty($selected_courses)) {
            $message = 'Please select at least one course';
            $message_type = 'error';
        } elseif (empty($selected_sections)) {
            $message = 'Please select at least one section';
            $message_type = 'error';
        } else {
            try {
                // Update teacher's assignments
                $teachers->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($teacher_id)],
                    ['$set' => [
                        'assigned_courses' => $selected_courses,
                        'assigned_sections' => $selected_sections,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                // Update sections - First remove teacher from ALL sections
                $sections->updateMany(
                    ['teacher_id' => $teacher['teacher_id'] ?? (string)$teacher['_id']],
                    ['$unset' => ['teacher_id' => '', 'teacher_name' => '']]
                );

                // Then add teacher to selected sections
                foreach ($selected_sections as $section_id) {
                    $sections->updateOne(
                        ['_id' => new MongoDB\BSON\ObjectId($section_id)],
                        ['$set' => [
                            'teacher_id' => $teacher['teacher_id'] ?? (string)$teacher['_id'],
                            'teacher_name' => $teacher['name'],
                            'updated_at' => new MongoDB\BSON\UTCDateTime()
                        ]]
                    );
                }

                $_SESSION['message'] = '✓ Teacher assigned successfully!';
                $_SESSION['message_type'] = 'success';
                header('Location: manage_teachers.php');
                exit;
            } catch (Exception $e) {
                $message = 'Error assigning teacher: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Get currently assigned data (for existing teacher)
$assigned_courses = $teacher['assigned_courses'] ?? [];
$assigned_sections = $teacher['assigned_sections'] ?? [];
?>

<style>
    .container {
        max-width: 1000px;
        margin: 0 auto;
    }

    .assign-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px 10px 0 0;
        margin-bottom: 0;
    }

    .assign-header h1 {
        margin: 0;
        font-size: 1.8em;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .teacher-info-card {
        background: white;
        padding: 25px;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .teacher-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        border-left: 4px solid #667eea;
    }

    .teacher-info-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .teacher-info-item strong {
        color: #667eea;
        min-width: 100px;
    }

    .form-card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .section-title {
        font-size: 1.2em;
        font-weight: 600;
        color: #667eea;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e0e0e0;
    }

    .info-box {
        background: #e7f3ff;
        border-left: 4px solid #667eea;
        padding: 12px 15px;
        border-radius: 4px;
        margin-bottom: 20px;
        font-size: 0.95em;
        color: #004085;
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

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 1em;
        box-sizing: border-box;
    }

    .form-group input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
    }

    .course-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }

    .course-card {
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        padding: 20px;
        transition: all 0.3s ease;
        background: #fafafa;
    }

    .course-card:hover {
        border-color: #667eea;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
    }

    .course-card.selected {
        border-color: #667eea;
        background: #f0f4ff;
    }

    .course-checkbox-label {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        margin-bottom: 15px;
    }

    .course-checkbox-label input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: #667eea;
    }

    .course-name {
        font-weight: 600;
        font-size: 1.05em;
        color: #333;
    }

    .course-code {
        color: #666;
        font-size: 0.9em;
        margin-top: 2px;
    }

    .sections-container {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #ddd;
    }

    .sections-title {
        font-size: 0.9em;
        font-weight: 600;
        color: #555;
        margin-bottom: 10px;
    }

    .section-checkbox-list {
        display: grid;
        gap: 8px;
    }

    .section-checkbox-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        background: white;
        border-radius: 5px;
        border: 1px solid #e0e0e0;
        transition: all 0.2s ease;
    }

    .section-checkbox-item:hover {
        background: #f8f9fa;
        border-color: #667eea;
    }

    .section-checkbox-item input[type="checkbox"] {
        width: 16px;
        height: 16px;
        cursor: pointer;
        accent-color: #667eea;
    }

    .section-checkbox-item label {
        margin: 0;
        cursor: pointer;
        flex: 1;
        font-size: 0.9em;
    }

    .section-checkbox-item.disabled {
        opacity: 0.5;
        pointer-events: none;
    }

    .button-group {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 2px solid #e0e0e0;
    }

    .btn-submit {
        flex: 1;
        background: #667eea;
        color: white;
        padding: 15px 30px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 1.05em;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-submit:hover {
        background: #5568d3;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .btn-cancel {
        flex: 1;
        background: #6c757d;
        color: white;
        padding: 15px 30px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 1.05em;
        cursor: pointer;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
    }

    .btn-cancel:hover {
        background: #5a6268;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(108, 117, 125, 0.4);
    }

    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 500;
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

    .no-sections-msg {
        color: #999;
        font-style: italic;
        font-size: 0.9em;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 5px;
        text-align: center;
    }

    .new-teacher-section {
        background: #fff9e6;
        border: 2px solid #ffc107;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="container">
    <div class="assign-header">
        <h1><?php echo $is_new_teacher ? '➕ Create & Assign Teacher' : '🚀 Assign Courses & Sections'; ?></h1>
    </div>

    <?php if (!$is_new_teacher): ?>
        <div class="teacher-info-card">
            <div class="teacher-info">
                <div class="teacher-info-item">
                    <strong>👨‍🏫 Teacher:</strong>
                    <span><?php echo htmlspecialchars($teacher['name']); ?></span>
                </div>
                <div class="teacher-info-item">
                    <strong>📧 Email:</strong>
                    <span><?php echo htmlspecialchars($teacher['email'] ?? 'N/A'); ?></span>
                </div>
                <div class="teacher-info-item">
                    <strong>🏢 Department:</strong>
                    <span><?php echo htmlspecialchars($teacher['department'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" action="" id="assignForm">
            <?php if ($is_new_teacher): ?>
                <!-- New Teacher Form -->
                <div class="new-teacher-section">
                    <h3 style="margin-top: 0; color: #856404;">👤 Teacher Information</h3>
                    
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required placeholder="e.g., Dr. John Smith">
                    </div>

                    <div class="form-group">
                        <label for="teacher_id">Teacher ID (Username) *</label>
                        <input type="text" id="teacher_id" name="teacher_id" required placeholder="e.g., T001, teacher001">
                        <small style="color: #666;">This will be used for login</small>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required placeholder="e.g., john@university.edu">
                    </div>

                    <div class="form-group">
                        <label for="department">Department *</label>
                        <input type="text" id="department" name="department" required placeholder="e.g., Computer Science">
                    </div>
                </div>
            <?php endif; ?>

            <!-- Courses Section -->
            <div class="section-title">📚 Select Courses</div>
            <div class="info-box">
                Choose which courses this teacher will teach. Sections will appear after selecting courses.
            </div>

            <?php if (empty($all_courses)): ?>
                <div class="no-sections-msg">No courses available. Please create courses first.</div>
            <?php else: ?>
                <div class="course-grid">
                    <?php foreach ($all_courses as $course): 
                        $course_id = (string)$course['_id'];
                        $is_assigned = in_array($course_id, $assigned_courses);
                        $course_sections = $sections_by_course[$course_id] ?? [];
                    ?>
                        <div class="course-card <?php echo $is_assigned ? 'selected' : ''; ?>" data-course-id="<?php echo $course_id; ?>">
                            <label class="course-checkbox-label">
                                <input type="checkbox" 
                                       name="courses[]" 
                                       value="<?php echo $course_id; ?>"
                                       class="course-checkbox"
                                       data-course-id="<?php echo $course_id; ?>"
                                       <?php echo $is_assigned ? 'checked' : ''; ?>>
                                <div>
                                    <div class="course-name"><?php echo htmlspecialchars($course['name'] ?? ''); ?></div>
                                    <div class="course-code"><?php echo htmlspecialchars($course['code'] ?? ''); ?></div>
                                </div>
                            </label>

                            <!-- Sections for this course -->
                            <div class="sections-container" 
                                 data-course-sections="<?php echo $course_id; ?>"
                                 style="<?php echo $is_assigned ? '' : 'display: none;'; ?>">
                                <?php if (empty($course_sections)): ?>
                                    <div class="no-sections-msg">No sections available for this course.</div>
                                <?php else: ?>
                                    <div class="sections-title">📋 Select Sections:</div>
                                    <div class="section-checkbox-list">
                                        <?php foreach ($course_sections as $section): 
                                            $section_id = (string)$section['_id'];
                                            $is_section_assigned = in_array($section_id, $assigned_sections);
                                        ?>
                                            <div class="section-checkbox-item <?php echo $is_assigned ? '' : 'disabled'; ?>">
                                                <input type="checkbox" 
                                                       id="section_<?php echo $section_id; ?>" 
                                                       name="sections[]" 
                                                       value="<?php echo $section_id; ?>"
                                                       class="section-checkbox"
                                                       data-parent-course="<?php echo $course_id; ?>"
                                                       <?php echo $is_section_assigned ? 'checked' : ''; ?>
                                                       <?php echo $is_assigned ? '' : 'disabled'; ?>>
                                                <label for="section_<?php echo $section_id; ?>">
                                                    Section <?php echo htmlspecialchars($section['section_name'] ?? $section['name'] ?? ''); ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="button-group">
                <button type="submit" class="btn-submit">
                    <span>✅</span>
                    <span><?php echo $is_new_teacher ? 'Create & Assign Teacher' : 'Update Assignment'; ?></span>
                </button>
                <a href="manage_teachers.php" class="btn-cancel">
                    <span>❌</span>
                    <span>Cancel</span>
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Handle course checkbox changes
document.querySelectorAll('.course-checkbox').forEach(function(courseCheckbox) {
    courseCheckbox.addEventListener('change', function() {
        const courseId = this.getAttribute('data-course-id');
        const courseCard = this.closest('.course-card');
        const sectionsContainer = courseCard.querySelector('[data-course-sections="' + courseId + '"]');
        const sectionCheckboxes = courseCard.querySelectorAll('.section-checkbox');
        
        if (this.checked) {
            courseCard.classList.add('selected');
            if (sectionsContainer) {
                sectionsContainer.style.display = 'block';
                sectionsContainer.querySelectorAll('.section-checkbox-item').forEach(function(item) {
                    item.classList.remove('disabled');
                });
                sectionCheckboxes.forEach(function(checkbox) {
                    checkbox.disabled = false;
                });
            }
        } else {
            courseCard.classList.remove('selected');
            if (sectionsContainer) {
                sectionsContainer.style.display = 'none';
                sectionsContainer.querySelectorAll('.section-checkbox-item').forEach(function(item) {
                    item.classList.add('disabled');
                });
                sectionCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = false;
                    checkbox.disabled = true;
                });
            }
        }
    });
});

// Form validation before submit
document.getElementById('assignForm').addEventListener('submit', function(e) {
    const checkedCourses = document.querySelectorAll('.course-checkbox:checked');
    const checkedSections = document.querySelectorAll('.section-checkbox:checked');
    
    if (checkedCourses.length === 0) {
        e.preventDefault();
        alert('⚠️ Please select at least one course!');
        return false;
    }
    
    if (checkedSections.length === 0) {
        e.preventDefault();
        alert('⚠️ Please select at least one section!');
        return false;
    }
    
    return true;
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.course-checkbox').forEach(function(courseCheckbox) {
        const courseId = courseCheckbox.getAttribute('data-course-id');
        const courseCard = courseCheckbox.closest('.course-card');
        const sectionsContainer = courseCard.querySelector('[data-course-sections="' + courseId + '"]');
        
        if (sectionsContainer) {
            if (courseCheckbox.checked) {
                sectionsContainer.style.display = 'block';
                courseCard.classList.add('selected');
                sectionsContainer.querySelectorAll('.section-checkbox').forEach(function(checkbox) {
                    checkbox.disabled = false;
                });
                sectionsContainer.querySelectorAll('.section-checkbox-item').forEach(function(item) {
                    item.classList.remove('disabled');
                });
            } else {
                sectionsContainer.style.display = 'none';
                courseCard.classList.remove('selected');
                sectionsContainer.querySelectorAll('.section-checkbox').forEach(function(checkbox) {
                    checkbox.disabled = true;
                });
                sectionsContainer.querySelectorAll('.section-checkbox-item').forEach(function(item) {
                    item.classList.add('disabled');
                });
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>