<?php
/**
 * My Results
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'My Results';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$submissions = $db->selectCollection('ct_submissions');
$cts = $db->selectCollection('class_tests');
$student_id = $_SESSION['user_id'];

// Get all submissions
$all_submissions = $submissions->find(['student_id' => $student_id], ['sort' => ['submitted_at' => -1]])->toArray();
?>

<div class="card">
    <h3>My Results</h3>
    <?php if (empty($all_submissions)): ?>
        <p>No CTs completed yet.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>CT Title</th>
                    <th>Subject</th>
                    <th>Type</th>
                    <th>Marks</th>
                    <th>Percentage</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_submissions as $submission): ?>
                    <?php
                    $ct = $cts->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['ct_id'])]);
                    if (!$ct) continue;
                    
                    $subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                    $total_marks = $submission['total_marks'] ?? 0;
                    $percentage = $ct['total_marks'] > 0 ? ($total_marks / $ct['total_marks']) * 100 : 0;
                    $is_evaluated = $submission['evaluated'] ?? false;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ct['title'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></td>
                        <td><?php echo strtoupper($ct['type'] ?? ''); ?></td>
                        <td><?php echo number_format($total_marks, 2); ?> / <?php echo $ct['total_marks']; ?></td>
                        <td><?php echo number_format($percentage, 2); ?>%</td>
                        <td><?php echo date('Y-m-d', $submission['submitted_at']->toDateTime()->getTimestamp()); ?></td>
                        <td>
                            <?php if ($is_evaluated): ?>
                                <span style="color: green;">Evaluated</span>
                            <?php else: ?>
                                <span style="color: orange;">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="view_result.php?submission_id=<?php echo $submission['_id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

