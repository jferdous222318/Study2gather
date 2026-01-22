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

<div class="card">
    <h3>CT Schedule - <?php echo htmlspecialchars($student_class); ?></h3>
    <?php if (empty($all_cts)): ?>
        <p>No CTs scheduled yet.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Subject</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Duration</th>
                    <th>Type</th>
                    <th>Total Marks</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_cts as $ct): ?>
                    <?php
                    $subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                    $has_submitted = $submissions->findOne(['ct_id' => (string)$ct['_id'], 'student_id' => $student_id]) !== null;
                    $is_past = ($ct['date'] ?? '') < date('Y-m-d');
                    $is_today = ($ct['date'] ?? '') === date('Y-m-d');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ct['title'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($ct['date'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($ct['time'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($ct['duration'] ?? 0); ?> min</td>
                        <td><?php echo strtoupper($ct['type'] ?? ''); ?></td>
                        <td><?php echo $ct['total_marks'] ?? 0; ?></td>
                        <td>
                            <?php if ($has_submitted): ?>
                                <span style="color: green;">Completed</span>
                            <?php elseif ($is_past): ?>
                                <span style="color: red;">Missed</span>
                            <?php elseif ($is_today): ?>
                                <span style="color: orange;">Today</span>
                            <?php else: ?>
                                <span style="color: blue;">Upcoming</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($has_submitted): ?>
                                <a href="view_result.php?submission_id=<?php 
                                    $sub = $submissions->findOne(['ct_id' => (string)$ct['_id'], 'student_id' => $student_id]);
                                    echo $sub['_id'];
                                ?>" class="btn btn-primary btn-sm">View Result</a>
                            <?php elseif (!$is_past): ?>
                                <a href="attend_ct.php?id=<?php echo $ct['_id']; ?>" class="btn btn-success btn-sm">Attend</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

