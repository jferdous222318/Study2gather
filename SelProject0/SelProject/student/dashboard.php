<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'Student Dashboard';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$student_id = $_SESSION['user_id'];

// Check if password must be changed
if (isset($_SESSION['must_change_password']) && $_SESSION['must_change_password'] === true) {
    header('Location: ../change_password.php');
    exit;
}

// Get student document
$students_coll = $db->selectCollection('students');
$student = $students_coll->findOne(['_id' => new MongoDB\BSON\ObjectId($student_id)]);

// Get collections
$courses_coll = $db->selectCollection('courses');
$sections_coll = $db->selectCollection('sections');
$cts_coll = $db->selectCollection('class_tests');

// Get enrolled sections from student document
$enrolled_section_ids = $student['enrolled_sections'] ?? [];
$enrolled_course_ids = $student['enrolled_courses'] ?? [];

// Group by course
$enrolled_courses = [];

if (!empty($enrolled_section_ids)) {
    foreach ($enrolled_section_ids as $section_id) {
        // Get section
        $section = $sections_coll->findOne(['_id' => $section_id]);
        
        if ($section) {
            // Get course for this section
            $course_id = $section['course_id'];
            $course = $courses_coll->findOne(['_id' => $course_id]);
            
            if ($course) {
                $course_code = $course['code'];
                
                if (!isset($enrolled_courses[$course_code])) {
                    $enrolled_courses[$course_code] = [
                        'course' => $course,
                        'sections' => []
                    ];
                }
                
                $enrolled_courses[$course_code]['sections'][] = $section;
            }
        }
    }
}

// Get upcoming CTs for enrolled sections
$upcoming_cts = [];
if (!empty($enrolled_section_ids)) {
    foreach ($enrolled_section_ids as $section_id) {
        $cts = $cts_coll->find([
            'section_id' => (string)$section_id,
            'status' => 'published',
            'scheduled_date' => ['$gte' => new DateTime()]
        ])->toArray();
        $upcoming_cts = array_merge($upcoming_cts, $cts);
    }
}
?>

<div class="container">
    <h1>📚 My Enrolled Courses</h1>
    
    <?php if (empty($enrolled_courses)): ?>
        <div class="card" style="text-align: center; padding: 40px;">
            <p style="color: #999; font-size: 1.2em;">You are not enrolled in any courses yet.</p>
            <p style="color: #666;">Contact your administrator to get enrolled.</p>
        </div>
    <?php else: ?>
        <div class="courses-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
            <?php foreach ($enrolled_courses as $course_code => $data): 
                $course = $data['course'];
                $sections = $data['sections'];
            ?>
                <div class="course-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 12px;">
                    <h3><?php echo htmlspecialchars($course['name'] ?? $course_code); ?></h3>
                    <p style="opacity: 0.9;"><?php echo htmlspecialchars($course['code'] ?? $course_code); ?></p>
                    
                    <div style="margin-top: 15px;">
                        <strong>Enrolled Sections:</strong>
                        <?php foreach ($sections as $section): ?>
                            <span style="display: inline-block; background: rgba(255,255,255,0.3); padding: 4px 10px; border-radius: 15px; margin: 5px 5px 0 0;">
                                Section <?php echo htmlspecialchars($section['name'] ?? ''); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    
                    <a href="course_view.php?code=<?php echo urlencode($course_code); ?>" style="display: inline-block; margin-top: 15px; background: white; color: #667eea; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: 600;">
                        View Course →
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <h2 style="margin-top: 40px;">📅 Upcoming Class Tests</h2>
    <?php if (empty($upcoming_cts)): ?>
        <p>No upcoming tests scheduled.</p>
    <?php else: ?>
        <div class="cts-grid" style="display: grid; gap: 15px;">
            <?php foreach ($upcoming_cts as $ct): ?>
                <div class="ct-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h4><?php echo htmlspecialchars($ct['title'] ?? 'Untitled'); ?></h4>
                    <p>Date: <?php echo $ct['scheduled_date']->toDateTime()->format('M d, Y h:i A'); ?></p>
                    <a href="attend_ct.php?id=<?php echo (string)$ct['_id']; ?>" class="btn" style="background: #667eea; color: white; padding: 8px 16px; border-radius: 5px; text-decoration: none; display: inline-block; margin-top: 10px;">
                        Attend CT →
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>