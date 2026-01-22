<?php
// filepath: c:\Users\user\Downloads\SelProject0 (2)\SelProject0\SelProject\teacher\course_sections.php
/**
 * Course Sections & CTs
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Course Sections';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');
$ctsColl = $db->selectCollection('class_tests');
$teacher_id = $_SESSION['user_id'];

$course_id = $_GET['course_id'] ?? '';
if (!$course_id) {
    header('Location: dashboard.php');
    exit;
}

$course = $coursesColl->findOne(['_id' => new MongoDB\BSON\ObjectId($course_id)]);
if (!$course) {
    header('Location: dashboard.php');
    exit;
}

// Get sections for this course assigned to teacher
$sectionsCursor = $sectionsColl->find([
    'course_id' => new MongoDB\BSON\ObjectId($course_id),
    'teachers' => $teacher_id
]);
$sections = iterator_to_array($sectionsCursor);

if (empty($sections)) {
    header('Location: dashboard.php');
    exit;
}

$sectionIds = array_map(function($s) { return $s['_id']; }, $sections);

// Get all CTs for these sections
$ctsCursor = $ctsColl->find(['section_id' => ['$in' => $sectionIds]]);
$allCts = iterator_to_array($ctsCursor);

// Separate past and upcoming
$now = new DateTime();
$pastCts = [];
$upcomingCts = [];

foreach ($allCts as $ct) {
    $ctDate = $ct['scheduled_date'] ?? null;
    if ($ctDate && $ctDate < $now) {
        $pastCts[] = $ct;
    } else {
        $upcomingCts[] = $ct;
    }
}

usort($pastCts, function($a, $b) {
    return $b['scheduled_date']->__toString() <=> $a['scheduled_date']->__toString();
});

usort($upcomingCts, function($a, $b) {
    return $a['scheduled_date']->__toString() <=> $b['scheduled_date']->__toString();
});
?>

<style>
    .breadcrumb {
        margin-bottom: 30px;
        padding: 10px 0;
        border-bottom: 2px solid #eee;
    }

    .breadcrumb a {
        color: #667eea;
        text-decoration: none;
        margin-right: 10px;
    }

    .breadcrumb a:hover {
        text-decoration: underline;
    }

    .section-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 2px solid #eee;
    }

    .section-tabs .tab {
        padding: 12px 20px;
        background: #f8f9fa;
        border: none;
        cursor: pointer;
        font-weight: 500;
        border-radius: 5px 5px 0 0;
        transition: all 0.3s ease;
        color: #666;
    }

    .section-tabs .tab.active {
        background: #667eea;
        color: white;
    }

    .section-tabs .tab:hover {
        background: #667eea;
        color: white;
    }

    .ct-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .ct-card {
        background: white;
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 20px;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .ct-card:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transform: translateY(-3px);
    }

    .ct-card .title {
        font-size: 1.2em;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .ct-card .date {
        color: #667eea;
        font-weight: 500;
        margin-bottom: 8px;
    }

    .ct-card .meta {
        font-size: 0.9em;
        color: #666;
        margin-bottom: 8px;
    }

    .ct-card .topics {
        font-size: 0.85em;
        color: #999;
        margin-bottom: 12px;
        max-height: 60px;
        overflow-y: auto;
    }

    .ct-card .btn-group {
        display: flex;
        gap: 8px;
        margin-top: 15px;
    }

    .ct-card a, .ct-card button {
        flex: 1;
        padding: 8px 12px;
        text-align: center;
        text-decoration: none;
        border: none;
        border-radius: 4px;
        font-size: 0.9em;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-view {
        background: #667eea;
        color: white;
    }

    .btn-view:hover {
        background: #5568d3;
    }

    .btn-edit {
        background: #ffc107;
        color: white;
    }

    .btn-edit:hover {
        background: #e0a800;
    }

    .btn-results {
        background: #17a2b8;
        color: white;
    }

    .btn-results:hover {
        background: #138496;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #999;
    }

    .empty-state h3 {
        margin-bottom: 10px;
        color: #666;
    }

    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 8px;
        text-align: center;
    }

    .stat-card .number {
        font-size: 2.5em;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .stat-card .label {
        font-size: 0.95em;
        opacity: 0.9;
    }
</style>

<div class="breadcrumb">
    <a href="dashboard.php">← Dashboard</a> / <strong><?php echo htmlspecialchars($course['name']); ?></strong>
</div>

<h1><?php echo htmlspecialchars($course['name']); ?> (<?php echo htmlspecialchars($course['code']); ?>)</h1>

<div class="stats-cards">
    <div class="stat-card">
        <div class="number"><?php echo count($sections); ?></div>
        <div class="label">Sections Teaching</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo count($pastCts); ?></div>
        <div class="label">Past CTs</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo count($upcomingCts); ?></div>
        <div class="label">Upcoming CTs</div>
    </div>
</div>

<div class="section-tabs">
    <button class="tab active" onclick="showTab('sections')">Sections</button>
    <button class="tab" onclick="showTab('past')">Past CTs</button>
    <button class="tab" onclick="showTab('upcoming')">Upcoming CTs</button>
</div>

<!-- Sections Tab -->
<div id="sections-tab" class="tab-content">
    <h2 style="margin-bottom: 20px;">Assigned Sections</h2>
    <div class="ct-grid">
        <?php foreach ($sections as $section): 
            $sectionCts = array_filter($allCts, function($ct) use ($section) {
                return (string)$ct['section_id'] === (string)$section['_id'];
            });
        ?>
            <div class="ct-card">
                <div class="title">Section <?php echo htmlspecialchars($section['name']); ?></div>
                <div class="meta">📚 <?php echo count($sectionCts); ?> Class Tests</div>
                <p style="color: #666; font-size: 0.9em; margin-bottom: 15px;">
                    Students: <?php echo count($section['students'] ?? []); ?>
                </p>
                <div class="btn-group">
                    <a href="section_details.php?section_id=<?php echo (string)$section['_id']; ?>" class="btn-results">View Details</a>
                    <a href="section_performance.php?section_id=<?php echo (string)$section['_id']; ?>" class="btn-results">Performance</a>
                    <a href="create_ct.php?section_id=<?php echo (string)$section['_id']; ?>" class="btn-view">+ Create CT</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Past CTs Tab -->
<div id="past-tab" class="tab-content" style="display: none;">
    <h2 style="margin-bottom: 20px;">Past Class Tests</h2>
    <?php if (empty($pastCts)): ?>
        <div class="empty-state">
            <h3>No past CTs</h3>
            <p>No class tests have been conducted yet.</p>
        </div>
    <?php else: ?>
        <div class="ct-grid">
            <?php foreach ($pastCts as $ct): 
                $section = $sectionsColl->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['section_id'])]);
                $dateStr = isset($ct['scheduled_date']) ? $ct['scheduled_date']->format('M d, Y') : 'N/A';
                $topics = array_unique(array_column($ct['questions'] ?? [], 'topic'));
            ?>
                <div class="ct-card">
                    <div class="title"><?php echo htmlspecialchars($ct['title']); ?></div>
                    <div class="date">📅 <?php echo $dateStr; ?></div>
                    <div class="meta">Section <?php echo htmlspecialchars($section['name']); ?> | <?php echo $ct['total_marks']; ?> Marks</div>
                    <?php if (!empty($topics)): ?>
                        <div class="topics">
                            <strong>Topics:</strong> <?php echo htmlspecialchars(implode(', ', $topics)); ?>
                        </div>
                    <?php endif; ?>
                    <div class="btn-group">
                        <a href="section_performance.php?section_id=<?php echo (string)$section['_id']; ?>" class="btn-results">Results</a>
                        <a href="add_questions.php?id=<?php echo (string)$ct['_id']; ?>" class="btn-view">View</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Upcoming CTs Tab -->
<div id="upcoming-tab" class="tab-content" style="display: none;">
    <h2 style="margin-bottom: 20px;">Upcoming Class Tests</h2>
    <?php if (empty($upcomingCts)): ?>
        <div class="empty-state">
            <h3>No upcoming CTs</h3>
            <p>Schedule a new CT to get started.</p>
            <a href="create_ct.php" class="btn btn-primary" style="margin-top: 15px; display: inline-block;">+ Schedule CT</a>
        </div>
    <?php else: ?>
        <div class="ct-grid">
            <?php foreach ($upcomingCts as $ct): 
                $section = $sectionsColl->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['section_id'])]);
                $dateStr = isset($ct['scheduled_date']) ? $ct['scheduled_date']->format('M d, Y h:i A') : 'N/A';
                $topics = array_unique(array_column($ct['questions'] ?? [], 'topic'));
            ?>
                <div class="ct-card">
                    <div class="title"><?php echo htmlspecialchars($ct['title']); ?></div>
                    <div class="date">📅 <?php echo $dateStr; ?></div>
                    <div class="meta">Section <?php echo htmlspecialchars($section['name']); ?> | <?php echo $ct['total_marks']; ?> Marks</div>
                    <?php if (!empty($topics)): ?>
                        <div class="topics">
                            <strong>Topics:</strong> <?php echo htmlspecialchars(implode(', ', $topics)); ?>
                        </div>
                    <?php endif; ?>
                    <div class="btn-group">
                        <a href="add_questions.php?id=<?php echo (string)$ct['_id']; ?>" class="btn-edit">Edit</a>
                        <a href="add_questions.php?id=<?php echo (string)$ct['_id']; ?>" class="btn-view">Questions</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
    
    // Show selected tab
    document.getElementById(tabName + '-tab').style.display = 'block';
    event.target.classList.add('active');
}
</script>

<?php require_once '../includes/footer.php'; ?>