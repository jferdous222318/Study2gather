<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'Course View';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$student_id = $_SESSION['user_id'];
$course_code = $_GET['code'] ?? null;

if (!$course_code) {
    $_SESSION['message'] = 'Course code is required';
    $_SESSION['message_type'] = 'error';
    header('Location: dashboard.php');
    exit;
}

// Get collections
$students_coll = $db->selectCollection('students');
$courses_coll = $db->selectCollection('courses');
$sections_coll = $db->selectCollection('sections');
$cts_coll = $db->selectCollection('class_tests');
$submissions_coll = $db->selectCollection('ct_submissions');

// Get student
$student = $students_coll->findOne(['_id' => new MongoDB\BSON\ObjectId($student_id)]);
$enrolled_section_ids = $student['enrolled_sections'] ?? [];

// Get course
$course = $courses_coll->findOne(['code' => $course_code]);

if (!$course) {
    $_SESSION['message'] = 'Course not found';
    $_SESSION['message_type'] = 'error';
    header('Location: dashboard.php');
    exit;
}

// Get enrolled sections for this course
$enrolled_sections = [];
foreach ($enrolled_section_ids as $section_id) {
    $section = $sections_coll->findOne(['_id' => $section_id]);
    if ($section && isset($section['course_id'])) {
        $section_course_id = is_object($section['course_id']) ? $section['course_id'] : new MongoDB\BSON\ObjectId($section['course_id']);
        if ((string)$section_course_id === (string)$course['_id']) {
            $enrolled_sections[] = $section;
        }
    }
}

// Get all CTs for enrolled sections
$all_cts = [];
$completed_cts = [];
$pending_cts = [];

foreach ($enrolled_sections as $section) {
    $section_id = (string)$section['_id'];
    
    $cts = $cts_coll->find([
        'section_id' => $section_id,
        'status' => 'published'
    ])->toArray();
    
    foreach ($cts as $ct) {
        $ct_id = (string)$ct['_id'];
        
        // Check if student has submitted
        $submission = $submissions_coll->findOne([
            'ct_id' => new MongoDB\BSON\ObjectId($ct_id),
            'student_id' => new MongoDB\BSON\ObjectId($student_id)
        ]);
        
        $ct['submission'] = $submission;
        $ct['section_name'] = $section['name'] ?? 'Unknown Section';
        
        if ($submission) {
            $completed_cts[] = $ct;
        } else {
            $pending_cts[] = $ct;
        }
        
        $all_cts[] = $ct;
    }
}
?>

<style>
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    .course-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 40px;
        border-radius: 12px;
        margin-bottom: 30px;
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
    }

    .course-header h1 {
        margin: 0 0 10px 0;
        font-size: 2.2em;
    }

    .course-code {
        background: rgba(255,255,255,0.3);
        padding: 8px 20px;
        border-radius: 25px;
        display: inline-block;
        font-weight: 600;
        margin-top: 10px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        text-align: center;
    }

    .stat-number {
        font-size: 2.5em;
        font-weight: 700;
        color: #667eea;
        margin-bottom: 5px;
    }

    .stat-label {
        color: #666;
        font-size: 0.95em;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .sections-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    .section-badge {
        display: inline-block;
        background: #e8f5e9;
        color: #2e7d32;
        padding: 8px 16px;
        border-radius: 20px;
        margin: 5px;
        font-weight: 600;
    }

    .cts-section {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    .cts-section h2 {
        color: #333;
        margin-top: 0;
        display: flex;
        align-items: center;
        gap: 10px;
        border-bottom: 2px solid #e0e0e0;
        padding-bottom: 10px;
    }

    .ct-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .ct-card {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border: 2px solid #dee2e6;
        border-radius: 10px;
        padding: 20px;
        transition: all 0.3s ease;
    }

    .ct-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }

    .ct-card.completed {
        border-color: #28a745;
        background: linear-gradient(135deg, #e8f5e9 0%, #d4edda 100%);
    }

    .ct-card.pending {
        border-color: #ffc107;
        background: linear-gradient(135deg, #fff3cd 0%, #fff8e1 100%);
    }

    .ct-title {
        font-size: 1.2em;
        font-weight: 700;
        color: #333;
        margin-bottom: 10px;
    }

    .ct-info {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 15px 0;
        font-size: 0.9em;
    }

    .ct-info-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #666;
    }

    .ct-status {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85em;
        margin-top: 10px;
    }

    .status-completed {
        background: #28a745;
        color: white;
    }

    .status-pending {
        background: #ffc107;
        color: #333;
    }

    .ct-actions {
        margin-top: 15px;
        display: flex;
        gap: 10px;
    }

    .btn {
        padding: 10px 20px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
        transform: translateY(-2px);
    }

    .btn-success {
        background: #28a745;
        color: white;
    }

    .btn-success:hover {
        background: #218838;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        color: #999;
    }

    .empty-state-icon {
        font-size: 3em;
        margin-bottom: 15px;
        opacity: 0.5;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
        margin-bottom: 20px;
    }

    .back-link:hover {
        color: #5568d3;
    }

    @media (max-width: 768px) {
        .course-header {
            padding: 25px;
        }

        .course-header h1 {
            font-size: 1.5em;
        }

        .ct-grid {
            grid-template-columns: 1fr;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container">
    <a href="dashboard.php" class="back-link">
        <span>←</span>
        <span>Back to Dashboard</span>
    </a>

    <div class="course-header">
        <h1>📚 <?php echo htmlspecialchars($course['name'] ?? 'Unknown Course'); ?></h1>
        <div class="course-code"><?php echo htmlspecialchars($course['code'] ?? 'N/A'); ?></div>
        <?php if (isset($course['description'])): ?>
            <p style="margin-top: 15px; opacity: 0.95;"><?php echo htmlspecialchars($course['description']); ?></p>
        <?php endif; ?>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($enrolled_sections); ?></div>
            <div class="stat-label">Enrolled Sections</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count($all_cts); ?></div>
            <div class="stat-label">Total Class Tests</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count($completed_cts); ?></div>
            <div class="stat-label">Completed Tests</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count($pending_cts); ?></div>
            <div class="stat-label">Pending Tests</div>
        </div>
    </div>

    <div class="sections-card">
        <h2>📍 Your Enrolled Sections</h2>
        <?php if (empty($enrolled_sections)): ?>
            <p style="color: #999;">No sections enrolled</p>
        <?php else: ?>
            <?php foreach ($enrolled_sections as $section): ?>
                <span class="section-badge">
                    Section <?php echo htmlspecialchars($section['name'] ?? 'Unknown'); ?>
                    <?php if (isset($section['teacher_name'])): ?>
                        - <?php echo htmlspecialchars($section['teacher_name']); ?>
                    <?php endif; ?>
                </span>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($pending_cts)): ?>
        <div class="cts-section">
            <h2>⏰ Pending Class Tests</h2>
            <div class="ct-grid">
                <?php foreach ($pending_cts as $ct): ?>
                    <div class="ct-card pending">
                        <div class="ct-title"><?php echo htmlspecialchars($ct['title'] ?? 'Untitled CT'); ?></div>
                        <div class="ct-info">
                            <div class="ct-info-item">
                                <span>📍</span>
                                <span><?php echo htmlspecialchars($ct['section_name']); ?></span>
                            </div>
                            <div class="ct-info-item">
                                <span>📅</span>
                                <span>
                                    <?php 
                                    if (isset($ct['scheduled_date'])) {
                                        echo $ct['scheduled_date']->toDateTime()->format('M d, Y h:i A');
                                    } else {
                                        echo 'Not scheduled';
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="ct-info-item">
                                <span>⏱️</span>
                                <span><?php echo $ct['duration'] ?? 'N/A'; ?> minutes</span>
                            </div>
                            <div class="ct-info-item">
                                <span>📊</span>
                                <span><?php echo $ct['total_marks'] ?? 'N/A'; ?> marks</span>
                            </div>
                        </div>
                        <span class="ct-status status-pending">⏳ Pending</span>
                        <div class="ct-actions">
                            <a href="attend_ct.php?id=<?php echo (string)$ct['_id']; ?>" class="btn btn-primary">
                                <span>✍️</span>
                                <span>Attend CT</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($completed_cts)): ?>
        <div class="cts-section">
            <h2>✅ Completed Class Tests</h2>
            <div class="ct-grid">
                <?php foreach ($completed_cts as $ct): 
                    $submission = $ct['submission'];
                ?>
                    <div class="ct-card completed">
                        <div class="ct-title"><?php echo htmlspecialchars($ct['title'] ?? 'Untitled CT'); ?></div>
                        <div class="ct-info">
                            <div class="ct-info-item">
                                <span>📍</span>
                                <span><?php echo htmlspecialchars($ct['section_name']); ?></span>
                            </div>
                            <div class="ct-info-item">
                                <span>🎯</span>
                                <span>Score: <?php echo $submission['score'] ?? 'Not graded'; ?> / <?php echo $ct['total_marks'] ?? 'N/A'; ?></span>
                            </div>
                            <div class="ct-info-item">
                                <span>📅</span>
                                <span>
                                    Submitted: 
                                    <?php 
                                    if (isset($submission['submitted_at'])) {
                                        echo $submission['submitted_at']->toDateTime()->format('M d, Y h:i A');
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                        <span class="ct-status status-completed">✅ Completed</span>
                        <div class="ct-actions">
                            <a href="view_submission.php?id=<?php echo (string)$submission['_id']; ?>" class="btn btn-success">
                                <span>👁️</span>
                                <span>View Details</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($all_cts)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📝</div>
            <h3>No Class Tests Yet</h3>
            <p>There are no class tests scheduled for this course at the moment.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>