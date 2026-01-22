<?php
/**
 * Admin - Edit Teacher
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Edit Teacher';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$teachers = $db->selectCollection('teachers');
$courses = $db->selectCollection('courses');
$sections = $db->selectCollection('sections');

// Get teacher ID
$teacher_id = $_GET['id'] ?? '';
if (!$teacher_id) {
    header('Location: manage_teachers.php');
    exit;
}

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
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $selected_courses = $_POST['courses'] ?? [];
    $selected_sections = $_POST['sections'] ?? [];

    // Validate
    if (!$name || !$email || !$department) {
        $message = 'Name, email, and department are required';
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Invalid email format';
        $message_type = 'error';
    } else {
        // Check if email exists (excluding current teacher)
        $existing = $teachers->findOne([
            'email' => $email,
            '_id' => ['$ne' => new MongoDB\BSON\ObjectId($teacher_id)]
        ]);
        
        if ($existing) {
            $message = 'Email already exists';
            $message_type = 'error';
        } else {
            try {
                // Update teacher
                $teachers->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($teacher_id)],
                    ['$set' => [
                        'name' => $name,
                        'email' => $email,
                        'department' => $department,
                        'assigned_courses' => $selected_courses,
                        'assigned_sections' => $selected_sections,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                // Update sections - Remove teacher from all sections first
                $sections->updateMany(
                    ['teacher_id' => $teacher['teacher_id'] ?? (string)$teacher['_id']],
                    ['$unset' => ['teacher_id' => '', 'teacher_name' => '']]
                );

                // Add teacher to selected sections
                foreach ($selected_sections as $section_id) {
                    $sections->updateOne(
                        ['_id' => new MongoDB\BSON\ObjectId($section_id)],
                        ['$set' => [
                            'teacher_id' => $teacher['teacher_id'] ?? (string)$teacher['_id'],
                            'teacher_name' => $name,
                            'updated_at' => new MongoDB\BSON\UTCDateTime()
                        ]]
                    );
                }

                $_SESSION['message'] = '✓ Teacher updated successfully!';
                $_SESSION['message_type'] = 'success';
                header('Location: manage_teachers.php');
                exit;
            } catch (Exception $e) {
                $message = 'Error updating teacher: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Get assigned courses and sections (as arrays of strings)
$assigned_courses = $teacher['assigned_courses'] ?? [];
$assigned_sections = $teacher['assigned_sections'] ?? [];
?>

<style>
    .form-container {
        max-width: 900px;
        margin: 0 auto;
    }

    .form-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px 10px 0 0;
        margin-bottom: 0;
    }

    .form-header h1 {
        margin: 0;
        font-size: 1.8em;
    }

    .form-body {
        background: white;
        padding: 30px;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .form-section {
        margin-bottom: 30px;
        padding-bottom: 25px;
        border-bottom: 2px solid #eee;
    }

    .form-section:last-of-type {
        border-bottom: none;
    }

    .form-section-title {
        font-size: 1.1em;
        font-weight: 600;
        color: #667eea;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-group {
        margin-bottom: 15px;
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
        transition: border-color 0.3s ease;
        box-sizing: border-box;
    }

    .form-group input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
    }

    .checkbox-group {
        margin-bottom: 15px;
    }

    .checkbox-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 12px;
    }

    .checkbox-item {
        display: flex;
        align-items: center;
        padding: 12px;
        background: #f8f9fa;
        border-radius: 5px;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .checkbox-item:hover {
        background: #e9ecef;
        border-color: #667eea;
    }

    .checkbox-item input[type="checkbox"] {
        width: 18px;
        height: 18px;
        margin-right: 10px;
        cursor: pointer;
        accent-color: #667eea;
    }

    .checkbox-item label {
        margin: 0;
        cursor: pointer;
        flex: 1;
        font-weight: 500;
    }

    .section-subsection {
        margin-bottom: 20px;
        padding: 15px;
        background: #fafbfc;
        border-left: 4px solid #667eea;
        border-radius: 5px;
    }

    .section-subsection-title {
        font-size: 0.95em;
        font-weight: 600;
        color: #667eea;
        margin-bottom: 12px;
    }

    .button-group {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn-submit {
        flex: 1;
        background: #667eea;
        color: white;
        padding: 12px 20px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .btn-submit:hover {
        background: #5568d3;
    }

    .btn-cancel {
        flex: 1;
        background: #6c757d;
        color: white;
        padding: 12px 20px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.3s ease;
    }

    .btn-cancel:hover {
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

    .info-box {
        background: #e7f3ff;
        border-left: 4px solid #667eea;
        padding: 12px;
        border-radius: 4px;
        font-size: 0.9em;
        color: #004085;
        margin-bottom: 15px;
    }
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="form-container">
    <div class="form-header">
        <h1>✏️ Edit Teacher</h1>
    </div>
    <div class="form-body">
        <form method="POST" action="">
            <!-- Basic Information Section -->
            <div class="form-section">
                <div class="form-section-title">ℹ️ Basic Information</div>
                
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($teacher['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($teacher['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="department">Department *</label>
                    <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($teacher['department'] ?? ''); ?>" required>
                </div>
            </div>

            <!-- Course Assignment Section -->
            <div class="form-section">
                <div class="form-section-title">📚 Assign Courses</div>
                <div class="info-box">
                    Select courses this teacher will teach.
                </div>
                
                <div class="checkbox-group">
                    <div class="checkbox-list">
                        <?php foreach ($all_courses as $course): 
                            $course_id = (string)$course['_id'];
                            $is_checked = in_array($course_id, $assigned_courses);
                        ?>
                            <div class="checkbox-item">
                                <input type="checkbox" 
                                       id="course_<?php echo $course_id; ?>" 
                                       name="courses[]" 
                                       value="<?php echo $course_id; ?>" 
                                       data-course-id="<?php echo $course_id; ?>"
                                       class="course-checkbox"
                                       <?php echo $is_checked ? 'checked' : ''; ?>>
                                <label for="course_<?php echo $course_id; ?>">
                                    <?php echo htmlspecialchars($course['name'] ?? ''); ?>
                                    <span style="font-size: 0.85em; color: #999;">(<?php echo htmlspecialchars($course['code'] ?? ''); ?>)</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Section Assignment Section -->
            <div class="form-section">
                <div class="form-section-title">🏢 Assign Sections</div>
                <div class="info-box">
                    Sections will appear after selecting courses. Only sections from selected courses can be assigned.
                </div>
                
                <div id="sections-container">
                    <?php foreach ($all_courses as $course): 
                        $course_id = (string)$course['_id'];
                        $course_sections = $sections_by_course[$course_id] ?? [];
                        if (empty($course_sections)) continue;
                        
                        $is_course_selected = in_array($course_id, $assigned_courses);
                    ?>
                        <div class="section-subsection" 
                             data-course-sections="<?php echo $course_id; ?>"
                             style="<?php echo $is_course_selected ? '' : 'display: none;'; ?>">
                            <div class="section-subsection-title">
                                📖 <?php echo htmlspecialchars($course['name'] ?? ''); ?>
                            </div>
                            <div class="checkbox-list">
                                <?php foreach ($course_sections as $section): 
                                    $section_id = (string)$section['_id'];
                                    $is_checked = in_array($section_id, $assigned_sections);
                                ?>
                                    <div class="checkbox-item">
                                        <input type="checkbox" 
                                               id="section_<?php echo $section_id; ?>" 
                                               name="sections[]" 
                                               value="<?php echo $section_id; ?>"
                                               class="section-checkbox"
                                               data-parent-course="<?php echo $course_id; ?>"
                                               <?php echo $is_checked ? 'checked' : ''; ?>
                                               <?php echo $is_course_selected ? '' : 'disabled'; ?>>
                                        <label for="section_<?php echo $section_id; ?>">
                                            Section <?php echo htmlspecialchars($section['section_name'] ?? $section['name'] ?? ''); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn-submit">✓ Update Teacher</button>
                <a href="manage_teachers.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
// Show/hide sections based on course selection
document.querySelectorAll('.course-checkbox').forEach(function(courseCheckbox) {
    courseCheckbox.addEventListener('change', function() {
        const courseId = this.getAttribute('data-course-id');
        const courseSectionDiv = document.querySelector('[data-course-sections="' + courseId + '"]');
        
        if (!courseSectionDiv) return;
        
        if (this.checked) {
            // Show sections for this course
            courseSectionDiv.style.display = 'block';
            courseSectionDiv.querySelectorAll('.section-checkbox').forEach(function(sectionCheckbox) {
                sectionCheckbox.disabled = false;
            });
        } else {
            // Hide sections and un