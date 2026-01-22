<?php
/**
 * Evaluate CT
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Evaluate CT';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$cts = $db->selectCollection('class_tests');
$submissions = $db->selectCollection('ct_submissions');
$students = $db->selectCollection('students');
$teacher_id = $_SESSION['user_id'];

$ct_id = $_GET['id'] ?? '';
if (!$ct_id) {
    header('Location: my_cts.php');
    exit;
}

$ct = $cts->findOne(['_id' => new MongoDB\BSON\ObjectId($ct_id)]);
if (!$ct || $ct['teacher_id'] !== $teacher_id) {
    header('Location: my_cts.php');
    exit;
}

$message = '';
$message_type = '';

// Handle evaluation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'evaluate') {
    $submission_id = $_POST['submission_id'] ?? '';
    $marks = $_POST['marks'] ?? [];
    
    $submission = $submissions->findOne(['_id' => new MongoDB\BSON\ObjectId($submission_id)]);
    if ($submission) {
        $question_marks = [];
        $total_marks = 0;
        
        foreach ($marks as $q_index => $mark) {
            $question_marks[$q_index] = (float)$mark;
            $total_marks += (float)$mark;
        }
        
        $submissions->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($submission_id)],
            ['$set' => [
                'question_marks' => $question_marks,
                'total_marks' => $total_marks,
                'evaluated' => true,
                'evaluated_at' => new MongoDB\BSON\UTCDateTime()
            ]]
        );
        
        $message = 'Marks updated successfully';
        $message_type = 'success';
    }
}

// Get all submissions for this CT
$all_submissions = $submissions->find(['ct_id' => $ct_id])->toArray();
$questions = $ct['questions'] ?? [];
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Evaluate: <?php echo htmlspecialchars($ct['title']); ?></h3>
    <p><strong>Type:</strong> <?php echo strtoupper($ct['type']); ?> | 
       <strong>Total Questions:</strong> <?php echo count($questions); ?></p>
</div>

<?php if ($ct['type'] === 'mcq'): ?>
    <div class="card">
        <h3>MCQ Submissions (Auto-evaluated)</h3>
        <?php if (empty($all_submissions)): ?>
            <p>No submissions yet.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Submitted At</th>
                        <th>Total Marks</th>
                        <th>Percentage</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_submissions as $submission): ?>
                        <?php
                        $student = $students->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['student_id'])]);
                        $total_marks = $submission['total_marks'] ?? 0;
                        $percentage = $ct['total_marks'] > 0 ? ($total_marks / $ct['total_marks']) * 100 : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['name'] ?? 'N/A'); ?></td>
                            <td><?php echo date('Y-m-d H:i', $submission['submitted_at']->toDateTime()->getTimestamp()); ?></td>
                            <td><?php echo number_format($total_marks, 2); ?> / <?php echo $ct['total_marks']; ?></td>
                            <td><?php echo number_format($percentage, 2); ?>%</td>
                            <td>
                                <a href="view_submission.php?submission_id=<?php echo $submission['_id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card">
        <h3>Written CT Submissions</h3>
        <?php if (empty($all_submissions)): ?>
            <p>No submissions yet.</p>
        <?php else: ?>
            <?php foreach ($all_submissions as $submission): ?>
                <?php
                $student = $students->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['student_id'])]);
                $is_evaluated = $submission['evaluated'] ?? false;
                ?>
                <div style="margin-bottom: 30px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 5px;">
                    <h4>Student: <?php echo htmlspecialchars($student['name'] ?? 'N/A'); ?></h4>
                    <p><strong>Submitted:</strong> <?php echo date('Y-m-d H:i', $submission['submitted_at']->toDateTime()->getTimestamp()); ?></p>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="evaluate">
                        <input type="hidden" name="submission_id" value="<?php echo $submission['_id']; ?>">
                        
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Question</th>
                                    <th>Answer</th>
                                    <th>Marks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submission['answers'] ?? [] as $answer): ?>
                                    <?php $q_index = $answer['q_index']; ?>
                                    <tr>
                                        <td>
                                            <strong>Q<?php echo $q_index + 1; ?>:</strong> (<?php echo $questions[$q_index]['marks'] ?? 0; ?> marks)<br>
                                            <?php echo htmlspecialchars($questions[$q_index]['question_text'] ?? ''); ?>
                                        </td>
                                        <td><?php echo nl2br(htmlspecialchars($answer['answer'] ?? '')); ?></td>
                                        <td>
                                            <input type="number" 
                                                   name="marks[<?php echo $q_index; ?>]" 
                                                   value="<?php echo $submission['question_marks'][$q_index] ?? 0; ?>"
                                                   min="0" 
                                                   max="<?php echo $questions[$q_index]['marks'] ?? 0; ?>"
                                                   step="0.5"
                                                   required>
                                            / <?php echo $questions[$q_index]['marks'] ?? 0; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <button type="submit" class="btn btn-success">Save Marks</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

