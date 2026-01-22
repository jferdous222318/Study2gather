<?php
/**
 * Section Details Page
 * Shows total CTs, past CTs list, and upcoming CTs count for a specific section
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Section Details';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$sectionsColl = $db->selectCollection('sections');
$coursesColl = $db->selectCollection('courses');
$ctsColl = $db->selectCollection('class_tests');
$teacher_id = $_SESSION['user_id'];

$section_id = $_GET['section_id'] ?? '';
if (!$section_id) {
    header('Location: dashboard.php');
    exit;
}

// Verify teacher is assigned to this section
$section = $sectionsColl->findOne([
    '_id' => new MongoDB\BSON\ObjectId($section_id),
    'teachers' => $teacher_id
]);

if (!$section) {
    echo "<div style='padding: 20px; text-align: center;'><h2>Access Denied</h2><p>You are not assigned to this section.</p><a href='dashboard.php'>← Back to Dashboard</a></div>";
    require_once '../includes/footer.php';
    exit;
}

// Get course info
$course = $coursesColl->findOne(['_id' => new MongoDB\BSON\ObjectId($section['course_id'])]);
if (!$course) {
    header('Location: dashboard.php');
    exit;
}

// Get all CTs for this section
$allCts = $ctsColl->find(['section_id' => new MongoDB\BSON\ObjectId($section_id)])->toArray();

// Separate past and upcoming CTs
$now = new DateTime();
$pastCts = [];
$upcomingCts = [];

foreach ($allCts as $ct) {
    $ctDate = $ct['scheduled_date'] ?? null;
    if ($ctDate) {
        if ($ctDate instanceof MongoDB\BSON\UTCDateTime) {
            $dateObj = $ctDate->toDateTime();
        } elseif ($ctDate instanceof DateTime) {
            $dateObj = $ctDate;
        } else {
            continue;
        }
        
        if ($dateObj < $now) {
            $pastCts[] = $ct;
        } else {
            $upcomingCts[] = $ct;
        }
    } else {
        // If no date, treat as upcoming/draft
        $upcomingCts[] = $ct;
    }
}

// Sort past CTs by date (newest first)
usort($pastCts, function($a, $b) {
    $dateA = $a['scheduled_date'] ?? null;
    $dateB = $b['scheduled_date'] ?? null;
    if ($dateA && $dateB) {
        if ($dateA instanceof MongoDB\BSON\UTCDateTime) $dateA = $dateA->toDateTime();
        if ($dateB instanceof MongoDB\BSON\UTCDateTime) $dateB = $dateB->toDateTime();
        return $dateB <=> $dateA;
    }
    return 0;
});

// Sort upcoming CTs by date (oldest first)
usort($upcomingCts, function($a, $b) {
    $dateA = $a['scheduled_date'] ?? null;
    $dateB = $b['scheduled_date'] ?? null;
    if ($dateA && $dateB) {
        if ($dateA instanceof MongoDB\BSON\UTCDateTime) $dateA = $dateA->toDateTime();
        if ($dateB instanceof MongoDB\BSON\UTCDateTime) $dateB = $dateB->toDateTime();
        return $dateA <=> $dateB;
    }
    return 0;
});

$totalCts = count($allCts);
$totalPastCts = count($pastCts);
$totalUpcomingCts = count($upcomingCts);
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

    .section-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 30px;
    }

    .section-header h1 {
        margin: 0 0 10px 0;
        font-size: 2em;
    }

    .section-header .meta {
        opacity: 0.9;
        font-size: 1.1em;
    }

    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        text-align: center;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.12);
    }

    .stat-card .number {
        font-size: 3em;
        font-weight: bold;
        color: #667eea;
        margin: 10px 0;
    }

    .stat-card .label {
        color: #666;
        font-size: 1em;
        font-weight: 500;
    }

    .content-section {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 30px;
    }

    .content-section h2 {
        margin-top: 0;
        color: #333;
        border-bottom: 2px solid #eee;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }

    .ct-list {
        display: grid;
        gap: 15px;
    }

    .ct-item-card {
        background: #f8f9fa;
        border-left: 4px solid #667eea;
        padding: 20px;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .ct-item-card:hover {
        background: #e9ecef;
        border-left-color: #764ba2;
        transform: translateX(5px);
    }

    .ct-item-card .title {
        font-size: 1.2em;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .ct-item-card .date {
        color: #667eea;
        font-weight: 500;
        margin-bottom: 8px;
    }

    .ct-item-card .meta {
        display: flex;
        gap: 20px;
        margin-bottom: 10px;
        flex-wrap: wrap;
        font-size: 0.9em;
        color: #666;
    }

    .ct-item-card .topics {
        background: white;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
        font-size: 0.9em;
        color: #555;
    }

    .ct-item-card .topics strong {
        color: #333;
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

    .btn-back {
        display: inline-block;
        padding: 10px 20px;
        background: #667eea;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        margin-top: 20px;
        transition: background 0.3s ease;
    }

    .btn-back:hover {
        background: #5568d3;
    }
</style>

<div class="breadcrumb">
    <a href="dashboard.php">← Dashboard</a> / 
    <a href="course_section.php?course_id=<?php echo (string)$course['_id']; ?>"><?php echo htmlspecialchars($course['name']); ?></a> / 
    <strong>Section <?php echo htmlspecialchars($section['name']); ?></strong>
</div>

<div class="section-header">
    <h1><?php echo htmlspecialchars($course['name']); ?> - Section <?php echo htmlspecialchars($section['name']); ?></h1>
    <div class="meta">
        Course Code: <?php echo htmlspecialchars($course['code']); ?> | 
        Students: <?php echo count($section['students'] ?? []); ?>
    </div>
</div>

<div class="stats-cards">
    <div class="stat-card">
        <div class="number"><?php echo $totalCts; ?></div>
        <div class="label">Total CTs</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo $totalPastCts; ?></div>
        <div class="label">Past CTs Taken</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo $totalUpcomingCts; ?></div>
        <div class="label">Upcoming CTs Planned</div>
    </div>
</div>

<div class="content-section">
    <h2>📋 Past Class Tests</h2>
    <?php if (empty($pastCts)): ?>
        <div class="empty-state">
            <h3>No Past CTs</h3>
            <p>No class tests have been conducted yet for this section.</p>
        </div>
    <?php else: ?>
        <div class="ct-list">
            <?php foreach ($pastCts as $ct): 
                $dateStr = 'N/A';
                if (isset($ct['scheduled_date'])) {
                    $ctDate = $ct['scheduled_date'];
                    if ($ctDate instanceof MongoDB\BSON\UTCDateTime) {
                        $dateObj = $ctDate->toDateTime();
                    } elseif ($ctDate instanceof DateTime) {
                        $dateObj = $ctDate;
                    } else {
                        $dateObj = null;
                    }
                    if ($dateObj) {
                        $dateStr = $dateObj->format('M d, Y');
                    }
                }
                
                // Get covered topics from questions
                $topics = [];
                if (isset($ct['questions']) && is_array($ct['questions'])) {
                    $topics = array_unique(array_column($ct['questions'], 'topic'));
                    $topics = array_filter($topics); // Remove empty values
                }
                
                $maxMarks = $ct['total_marks'] ?? 'N/A';
            ?>
                <div class="ct-item-card">
                    <div class="title"><?php echo htmlspecialchars($ct['title'] ?? 'Untitled CT'); ?></div>
                    <div class="date">📅 <?php echo $dateStr; ?></div>
                    <div class="meta">
                        <span><strong>Maximum Marks:</strong> <?php echo $maxMarks; ?></span>
                        <?php if (!empty($topics)): ?>
                            <span><strong>Topics:</strong> <?php echo count($topics); ?> topic(s)</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($topics)): ?>
                        <div class="topics">
                            <strong>Covered Topics:</strong> <?php echo htmlspecialchars(implode(', ', $topics)); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="content-section">
    <h2>📅 Upcoming Class Tests</h2>
    <?php if (empty($upcomingCts)): ?>
        <div class="empty-state">
            <h3>No Upcoming CTs</h3>
            <p>No upcoming class tests are scheduled for this section.</p>
            <a href="create_ct.php?section_id=<?php echo (string)$section['_id']; ?>" class="btn-back">+ Schedule CT</a>
        </div>
    <?php else: ?>
        <div class="ct-list">
            <?php foreach ($upcomingCts as $ct): 
                $dateStr = 'N/A';
                $timeStr = '';
                if (isset($ct['scheduled_date'])) {
                    $ctDate = $ct['scheduled_date'];
                    if ($ctDate instanceof MongoDB\BSON\UTCDateTime) {
                        $dateObj = $ctDate->toDateTime();
                    } elseif ($ctDate instanceof DateTime) {
                        $dateObj = $ctDate;
                    } else {
                        $dateObj = null;
                    }
                    if ($dateObj) {
                        $dateStr = $dateObj->format('M d, Y');
                        $timeStr = $dateObj->format('h:i A');
                    }
                }
                
                $topics = [];
                if (isset($ct['questions']) && is_array($ct['questions'])) {
                    $topics = array_unique(array_column($ct['questions'], 'topic'));
                    $topics = array_filter($topics);
                }
                
                $maxMarks = $ct['total_marks'] ?? 'N/A';
            ?>
                <div class="ct-item-card" style="border-left-color: #28a745;">
                    <div class="title"><?php echo htmlspecialchars($ct['title'] ?? 'Untitled CT'); ?></div>
                    <div class="date">📅 <?php echo $dateStr; ?><?php echo $timeStr ? ' at ' . $timeStr : ''; ?></div>
                    <div class="meta">
                        <span><strong>Maximum Marks:</strong> <?php echo $maxMarks; ?></span>
                        <?php if (!empty($topics)): ?>
                            <span><strong>Topics:</strong> <?php echo count($topics); ?> topic(s)</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($topics)): ?>
                        <div class="topics">
                            <strong>Planned Topics:</strong> <?php echo htmlspecialchars(implode(', ', $topics)); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<a href="course_section.php?course_id=<?php echo (string)$course['_id']; ?>" class="btn-back">← Back to Course</a>

<?php require_once '../includes/footer.php'; ?>
