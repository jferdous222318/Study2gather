<?php
/**
 * Admin - Enroll Student in Courses
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Enroll Student';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$students = $db->selectCollection('students');
$courses = $db->selectCollection('courses');
$sections = $db->selectCollection('sections');

$student_id = $_GET['id'] ?? null;

if (!$student_id) {
    $_SESSION['message'] = 'Student ID required';
    $_SESSION['message_type'] = 'error';
    header('Location: manage_students.php');
    exit;
}

try {
    $student = $students->findOne(['_id' => new MongoDB\BSON\ObjectId($student_id)]);
    
    if (!$student) {
        $_SESSION['message'] = 'Student not found';
        $_SESSION['message_type'] = 'error';
        header('Location: manage_students.php');
        exit;
    }
} catch (Exception $e) {
    $_SESSION['message'] = 'Invalid student ID';
    $_SESSION['message_type'] = 'error';
    header('Location: manage_students.php');
    exit;
}

// Get all courses
$all_courses = $courses->find()->toArray();

// Get all sections
$all_sections = $sections->find()->toArray();

// Group sections by course_id
$sections_by_course = [];
foreach ($all_sections as $section) {
    // Get course_id as string
    if (isset($section['course_id'])) {
        $course_id = is_object($section['course_id']) 
            ? (string)$section['course_id'] 
            : $section['course_id'];
        
        if (!isset($sections_by_course[$course_id])) {
            $sections_by_course[$course_id] = [];
        }
        $sections_by_course[$course_id][] = $section;
    }
}

// Get student's current enrolled sections (as strings)
$enrolled_sections = [];
if (isset($student['enrolled_sections']) && is_array($student['enrolled_sections'])) {
    foreach ($student['enrolled_sections'] as $sec) {
        $enrolled_sections[] = is_object($sec) ? (string)$sec : $sec;
    }
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_sections = $_POST['sections'] ?? [];
    
    if (empty($selected_sections)) {
        $message = 'Please select at least one section';
        $message_type = 'error';
    } else {
        try {
            // Convert selected section IDs to ObjectId
            $section_object_ids = [];
            $course_object_ids = [];
            
            foreach ($selected_sections as $section_id) {
                $section_object_ids[] = new MongoDB\BSON\ObjectId($section_id);
                
                // Get the course for this section
                $section = $sections->findOne(['_id' => new MongoDB\BSON\ObjectId($section_id)]);
                if ($section && isset($section['course_id'])) {
                    $course_id = $section['course_id'];
                    // Convert to ObjectId if it's a string
                    if (!is_object($course_id)) {
                        $course_id = new MongoDB\BSON\ObjectId($course_id);
                    }
                    // Add to array if not already there
                    $found = false;
                    foreach ($course_object_ids as $existing_course) {
                        if ((string)$existing_course === (string)$course_id) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $course_object_ids[] = $course_id;
                    }
                }
            }
            
            // Update student with enrolled courses and sections
            $result = $students->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($student_id)],
                ['$set' => [
                    'enrolled_courses' => $course_object_ids,
                    'enrolled_sections' => $section_object_ids,
                    'updated_at' => new MongoDB\BSON\UTCDateTime()
                ]]
            );
            
            if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
                $_SESSION['message'] = '✓ Student enrolled successfully in ' . count($section_object_ids) . ' section(s)!';
                $_SESSION['message_type'] = 'success';
                header('Location: manage_students.php');
                exit;
            } else {
                $message = 'No changes were made';
                $message_type = 'error';
            }
        } catch (Exception $e) {
            $message = 'Error enrolling student: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}
?>

<style>
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    .enroll-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px 10px 0 0;
        margin-bottom: 0;
    }

    .enroll-header h1 {
        margin: 0;
        font-size: 1.8em;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .student-info-card {
        background: white;
        padding: 25px;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .student-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
        background: #e8f5e9;
        padding: 20px;
        border-radius: 8px;
        border-left: 4px solid #4caf50;
    }

    .student-info-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .student-info-item strong {
        color: #2e7d32;
        min-width: 120px;
    }

    .form-card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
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
        background: #fff3cd;
        border-left: 4px solid #ffc107;
        padding: 12px 15px;
        border-radius: 4px;
        margin-bottom: 20px;
        font-size: 0.95em;
        color: #856404;
    }

    .course-card {
        margin-bottom: 25px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        overflow: hidden;
        background: white;
        transition: all 0.3s ease;
    }

    .course-card:hover {
        border-color: #667eea;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
    }

    .course-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 15px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 2px solid #dee2e6;
    }

    .course-title {
        font-size: 1.1em;
        font-weight: 700;
        color: #333;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .course-code {
        background: #667eea;
        color: white;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 600;
    }

    .course-sections {
        padding: 20px;
        background: #fafafa;
    }

    .sections-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 15px;
    }

    .section-checkbox-wrapper {
        background: white;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        padding: 15px;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .section-checkbox-wrapper:hover {
        border-color: #667eea;
        background: #f8f9ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(102, 126, 234, 0.15);
    }

    .section-checkbox-wrapper.selected {
        border-color: #28a745;
        background: #e8f5e9;
    }

    .section-checkbox-label {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        cursor: pointer;
    }

    .section-checkbox-label input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: #28a745;
        margin-top: 2px;
    }

    .section-details {
        flex: 1;
    }

    .section-name {
        font-weight: 700;
        color: #333;
        font-size: 1.05em;
        margin-bottom: 8px;
    }

    .section-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .section-info-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #666;
        font-size: 0.9em;
    }

    .no-sections-msg {
        color: #999;
        font-style: italic;
        padding: 20px;
        text-align: center;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .button-group {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 2px solid #e0e0e0;
    }

    .btn {
        flex: 1;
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

    .btn-primary {
        background: #28a745;
        color: white;
    }

    .btn-primary:hover {
        background: #218838;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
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

    .enrollment-summary {
        background: #e3f2fd;
        border-left: 4px solid #2196f3;
        padding: 15px 20px;
        border-radius: 4px;
        margin-bottom: 20px;
        display: none;
    }

    .enrollment-summary.active {
        display: block;
    }

    .enrollment-summary h4 {
        margin: 0 0 10px 0;
        color: #1976d2;
        font-size: 1em;
    }

    .enrolled-count {
        font-size: 1.8em;
        font-weight: 700;
        color: #1976d2;
    }

    .empty-courses {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 10px;
    }

    .empty-courses-icon {
        font-size: 4em;
        margin-bottom: 20px;
        opacity: 0.3;
    }
</style>

<div class="container">
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="enroll-header">
        <h1>📚 Enroll Student in Courses</h1>
    </div>

    <div class="student-info-card">
        <div class="student-info">
            <div class="student-info-item">
                <strong>👤 Student:</strong>
                <span><?php echo htmlspecialchars($student['name'] ?? 'Unknown'); ?></span>
            </div>
            <div class="student-info-item">
                <strong>🆔 Student ID:</strong>
                <span><?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?></span>
            </div>
            <div class="student-info-item">
                <strong>📧 Email:</strong>
                <span><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></span>
            </div>
            <div class="student-info-item">
                <strong>📅 Trimester:</strong>
                <span><?php echo htmlspecialchars($student['trimester'] ?? 'Not assigned'); ?></span>
            </div>
        </div>
    </div>

    <div class="form-card">
        <form method="POST" id="enrollForm">
            <div class="section-title">🎓 Select Course Sections</div>
            
            <div class="info-box">
                💡 <strong>Instructions:</strong> Below you can see all courses and their available sections. Check the boxes for the sections you want to enroll this student in. Each course shows its sections grouped together.
            </div>

            <div class="enrollment-summary" id="enrollmentSummary">
                <h4>📊 Current Selection</h4>
                <p><span class="enrolled-count" id="sectionCount">0</span> section(s) selected from <span class="enrolled-count" id="courseCount">0</span> course(s)</p>
            </div>

            <?php if (empty($all_courses)): ?>
                <div class="empty-courses">
                    <div class="empty-courses-icon">📚</div>
                    <h3>No Courses Available</h3>
                    <p>Please create courses and sections first before enrolling students.</p>
                </div>
            <?php else: ?>
                <?php foreach ($all_courses as $course): 
                    $course_id = (string)$course['_id'];
                    $course_sections = $sections_by_course[$course_id] ?? [];
                ?>
                    <div class="course-card">
                        <div class="course-header">
                            <div class="course-title">
                                📖 <?php echo htmlspecialchars($course['name'] ?? 'Unknown Course'); ?>
                            </div>
                            <div class="course-code">
                                <?php echo htmlspecialchars($course['code'] ?? 'N/A'); ?>
                            </div>
                        </div>

                        <div class="course-sections">
                            <?php if (empty($course_sections)): ?>
                                <div class="no-sections-msg">
                                    ⚠️ No sections available for this course yet
                                </div>
                            <?php else: ?>
                                <div class="sections-grid">
                                    <?php foreach ($course_sections as $section): 
                                        $section_id = (string)$section['_id'];
                                        $is_enrolled = in_array($section_id, $enrolled_sections);
                                    ?>
                                        <div class="section-checkbox-wrapper <?php echo $is_enrolled ? 'selected' : ''; ?>" 
                                             data-section-id="<?php echo $section_id; ?>"
                                             data-course-id="<?php echo $course_id; ?>">
                                            <label class="section-checkbox-label">
                                                <input type="checkbox" 
                                                       name="sections[]" 
                                                       value="<?php echo $section_id; ?>" 
                                                       class="section-checkbox"
                                                       <?php echo $is_enrolled ? 'checked' : ''; ?>>
                                                <div class="section-details">
                                                    <div class="section-name">
                                                        📍 Section <?php echo htmlspecialchars($section['section_name'] ?? $section['name'] ?? 'Unknown'); ?>
                                                    </div>
                                                    <div class="section-info">
                                                        <?php if (isset($section['teacher_name'])): ?>
                                                            <div class="section-info-item">
                                                                <span>👨‍🏫</span>
                                                                <span><strong>Teacher:</strong> <?php echo htmlspecialchars($section['teacher_name']); ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (isset($section['schedule'])): ?>
                                                            <div class="section-info-item">
                                                                <span>🕐</span>
                                                                <span><strong>Schedule:</strong> <?php echo htmlspecialchars($section['schedule']); ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (isset($section['room'])): ?>
                                                            <div class="section-info-item">
                                                                <span>🚪</span>
                                                                <span><strong>Room:</strong> <?php echo htmlspecialchars($section['room']); ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">
                    <span>✅</span>
                    <span>Enroll Student</span>
                </button>
                <a href="manage_students.php" class="btn btn-secondary">
                    <span>❌</span>
                    <span>Cancel</span>
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Track selected courses
const selectedCourses = new Set();

// Handle checkbox changes
document.querySelectorAll('.section-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        const wrapper = this.closest('.section-checkbox-wrapper');
        const courseId = wrapper.dataset.courseId;
        
        if (this.checked) {
            wrapper.classList.add('selected');
            selectedCourses.add(courseId);
        } else {
            wrapper.classList.remove('selected');
            // Check if any other sections from this course are still selected
            const courseSections = document.querySelectorAll(`[data-course-id="${courseId}"] .section-checkbox:checked`);
            if (courseSections.length === 0) {
                selectedCourses.delete(courseId);
            }
        }
        updateEnrollmentCount();
    });
});

// Update enrollment count
function updateEnrollmentCount() {
    const checkedSections = document.querySelectorAll('.section-checkbox:checked');
    const count = checkedSections.length;
    const summary = document.getElementById('enrollmentSummary');
    const sectionCountElement = document.getElementById('sectionCount');
    const courseCountElement = document.getElementById('courseCount');
    
    if (count > 0) {
        summary.classList.add('active');
        sectionCountElement.textContent = count;
        courseCountElement.textContent = selectedCourses.size;
    } else {
        summary.classList.remove('active');
    }
}

// Form validation
document.getElementById('enrollForm').addEventListener('submit', function(e) {
    const checkedSections = document.querySelectorAll('.section-checkbox:checked');
    
    if (checkedSections.length === 0) {
        e.preventDefault();
        alert('⚠️ Please select at least one section to enroll the student!');
        return false;
    }
    
    // Confirm enrollment
    const confirmMsg = `Are you sure you want to enroll this student in ${checkedSections.length} section(s) from ${selectedCourses.size} course(s)?`;
    if (!confirm(confirmMsg)) {
        e.preventDefault();
        return false;
    }
    
    return true;
});

// Initialize count on page load
document.addEventListener('DOMContentLoaded', function() {
    // Build initial selectedCourses set
    document.querySelectorAll('.section-checkbox:checked').forEach(function(checkbox) {
        const wrapper = checkbox.closest('.section-checkbox-wrapper');
        const courseId = wrapper.dataset.courseId;
        selectedCourses.add(courseId);
    });
    updateEnrollmentCount();
});
</script>

<?php require_once '../includes/footer.php'; ?>