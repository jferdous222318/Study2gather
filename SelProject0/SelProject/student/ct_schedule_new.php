<?php
/**
 * CT Schedule
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'CT Schedule';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$cts = $db->selectCollection('class_tests');
$submissions = $db->selectCollection('ct_submissions');
$student_id = $_SESSION['user_id'];

// Get student info
$student = $db->selectCollection('students')->findOne(['_id' => new MongoDB\BSON\ObjectId($student_id)]);
$student_class = $student['class'] ?? '';

// Get all CTs (showing all for now, no enrollment system)
$all_cts = $cts->find()->toArray();

// Sort by date
usort($all_cts, function($a, $b) {
    return strcmp($a['date'] ?? '', $b['date'] ?? '');
});

// Group CTs by status
$today = date('Y-m-d');
$upcoming_cts_schedule = [];
$today_cts = [];
$past_cts = [];

foreach ($all_cts as $ct) {
    $ct_date = $ct['date'] ?? '';
    if ($ct_date === $today) {
        $today_cts[] = $ct;
    } elseif ($ct_date > $today) {
        $upcoming_cts_schedule[] = $ct;
    } else {
        $past_cts[] = $ct;
    }
}
?>

<div class="schedule-container">
    <div class="schedule-header">
        <div class="schedule-title-wrapper">
            <div class="schedule-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <div>
                <h2>Complete CT Schedule</h2>
                <p>All available class tests across all subjects</p>
            </div>
        </div>
        <div class="schedule-stats">
            <span class="schedule-stat">Total: <?php echo count($all_cts); ?></span>
        </div>
    </div>

    <?php if (empty($all_cts)): ?>
        <div class="empty-state-large">
            <div class="empty-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <h3>No CTs Available</h3>
            <p>There are no class tests scheduled yet. Your teachers will create CTs soon.</p>
        </div>
    <?php else: ?>
        <!-- Today's CTs -->
        <?php if (!empty($today_cts)): ?>
            <div class="schedule-section">
                <div class="section-badge today-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    Today's Tests
                </div>
                <div class="ct-schedule-grid">
                    <?php foreach ($today_cts as $ct): 
                        $subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                        $has_submitted = $submissions->findOne(['ct_id' => (string)$ct['_id'], 'student_id' => $student_id]) !== null;
                    ?>
                        <div class="schedule-ct-card today-card">
                            <div class="ct-badge-wrapper">
                                <span class="ct-type-badge ct-type-<?php echo strtolower($ct['type'] ?? 'mcq'); ?>">
                                    <?php echo strtoupper($ct['type'] ?? 'MCQ'); ?>
                                </span>
                                <span class="urgent-badge">🔥 Today</span>
                            </div>
                            <h3><?php echo htmlspecialchars($ct['title'] ?? ''); ?></h3>
                            <p class="ct-subject"><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></p>
                            <div class="ct-meta">
                                <span>⏰ <?php echo htmlspecialchars($ct['time'] ?? ''); ?></span>
                                <span>⏱️ <?php echo $ct['duration'] ?? 0; ?> min</span>
                                <span>📝 <?php echo $ct['total_marks'] ?? 0; ?> marks</span>
                            </div>
                            <?php if ($has_submitted): ?>
                                <span class="status-badge completed">✓ Completed</span>
                            <?php else: ?>
                                <a href="attend_ct.php?id=<?php echo $ct['_id']; ?>" class="attend-btn-schedule">
                                    Attend Now →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Upcoming CTs -->
        <?php if (!empty($upcoming_cts_schedule)): ?>
            <div class="schedule-section">
                <div class="section-badge upcoming-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    Upcoming Tests
                </div>
                <div class="ct-schedule-grid">
                    <?php foreach ($upcoming_cts_schedule as $ct): 
                        $subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                        $has_submitted = $submissions->findOne(['ct_id' => (string)$ct['_id'], 'student_id' => $student_id]) !== null;
                    ?>
                        <div class="schedule-ct-card">
                            <div class="ct-badge-wrapper">
                                <span class="ct-type-badge ct-type-<?php echo strtolower($ct['type'] ?? 'mcq'); ?>">
                                    <?php echo strtoupper($ct['type'] ?? 'MCQ'); ?>
                                </span>
                            </div>
                            <h3><?php echo htmlspecialchars($ct['title'] ?? ''); ?></h3>
                            <p class="ct-subject"><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></p>
                            <div class="ct-meta">
                                <span>📅 <?php echo date('M d, Y', strtotime($ct['date'] ?? '')); ?></span>
                                <span>⏰ <?php echo htmlspecialchars($ct['time'] ?? ''); ?></span>
                                <span>⏱️ <?php echo $ct['duration'] ?? 0; ?> min</span>
                                <span>📝 <?php echo $ct['total_marks'] ?? 0; ?> marks</span>
                            </div>
                            <?php if ($has_submitted): ?>
                                <span class="status-badge completed">✓ Completed</span>
                            <?php else: ?>
                                <a href="attend_ct.php?id=<?php echo $ct['_id']; ?>" class="attend-btn-schedule">
                                    Attend CT →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Past CTs -->
        <?php if (!empty($past_cts)): ?>
            <div class="schedule-section">
                <div class="section-badge past-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    Past Tests
                </div>
                <div class="ct-schedule-grid">
                    <?php foreach ($past_cts as $ct): 
                        $subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                        $has_submitted = $submissions->findOne(['ct_id' => (string)$ct['_id'], 'student_id' => $student_id]) !== null;
                    ?>
                        <div class="schedule-ct-card past-card">
                            <div class="ct-badge-wrapper">
                                <span class="ct-type-badge ct-type-<?php echo strtolower($ct['type'] ?? 'mcq'); ?>">
                                    <?php echo strtoupper($ct['type'] ?? 'MCQ'); ?>
                                </span>
                            </div>
                            <h3><?php echo htmlspecialchars($ct['title'] ?? ''); ?></h3>
                            <p class="ct-subject"><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></p>
                            <div class="ct-meta">
                                <span>📅 <?php echo date('M d, Y', strtotime($ct['date'] ?? '')); ?></span>
                                <span>⏰ <?php echo htmlspecialchars($ct['time'] ?? ''); ?></span>
                                <span>⏱️ <?php echo $ct['duration'] ?? 0; ?> min</span>
                                <span>📝 <?php echo $ct['total_marks'] ?? 0; ?> marks</span>
                            </div>
                            <?php if ($has_submitted): ?>
                                <?php 
                                    $sub = $submissions->findOne(['ct_id' => (string)$ct['_id'], 'student_id' => $student_id]);
                                ?>
                                <a href="view_result.php?submission_id=<?php echo $sub['_id']; ?>" class="view-result-btn">
                                    View Result →
                                </a>
                            <?php else: ?>
                                <span class="status-badge missed">⚠ Missed</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
