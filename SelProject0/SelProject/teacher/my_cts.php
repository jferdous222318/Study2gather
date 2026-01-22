<?php
/**
 * My CTs
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'My CTs';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$cts = $db->selectCollection('class_tests');
$subjects = $db->selectCollection('subjects');
$teacher_id = $_SESSION['user_id'];

// Get all CTs by this teacher
$my_cts = $cts->find(['teacher_id' => $teacher_id])->toArray();

// Sort by date
usort($my_cts, function($a, $b) {
    return strcmp($a['date'] ?? '', $b['date'] ?? '');
});
?>

<div class="card">
    <h3>My Class Tests</h3>
    <?php if (empty($my_cts)): ?>
        <p>No CTs created yet. <a href="create_ct.php">Create your first CT</a></p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Questions</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($my_cts as $ct): ?>
                    <?php
                    $subject = $subjects->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                    $questions_count = count($ct['questions'] ?? []);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ct['title'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($ct['class'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($ct['date'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($ct['time'] ?? ''); ?></td>
                        <td><?php echo strtoupper($ct['type'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($ct['status'] ?? 'draft'); ?></td>
                        <td><?php echo $questions_count; ?></td>
                        <td>
                            <a href="add_questions.php?id=<?php echo $ct['_id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                            <a href="evaluate.php?id=<?php echo $ct['_id']; ?>" class="btn btn-success btn-sm">Evaluate</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

