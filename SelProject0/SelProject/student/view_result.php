<?php
/**
 * View Result
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'View Result';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$submissions = $db->selectCollection('ct_submissions');
$cts = $db->selectCollection('class_tests');
$student_id = $_SESSION['user_id'];

$submission_id = $_GET['submission_id'] ?? '';
if (!$submission_id) {
    header('Location: my_results.php');
    exit;
}

$submission = $submissions->findOne(['_id' => new MongoDB\BSON\ObjectId($submission_id)]);
if (!$submission || $submission['student_id'] !== $student_id) {
    header('Location: my_results.php');
    exit;
}

$ct = $cts->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['ct_id'])]);
$subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
$questions = $ct['questions'] ?? [];

$total_marks = $submission['total_marks'] ?? 0;
$percentage = $ct['total_marks'] > 0 ? ($total_marks / $ct['total_marks']) * 100 : 0;
?>

<div class="card">
    <h3><?php echo htmlspecialchars($ct['title']); ?></h3>
    <p><strong>Subject:</strong> <?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?> | 
       <strong>Type:</strong> <?php echo strtoupper($ct['type']); ?></p>
    <div style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
        <h2 style="color: #667eea; margin-bottom: 10px;">
            Marks: <?php echo number_format($total_marks, 2); ?> / <?php echo $ct['total_marks']; ?>
        </h2>
        <h3 style="color: #28a745;">
            Percentage: <?php echo number_format($percentage, 2); ?>%
        </h3>
    </div>
</div>

<div class="card">
    <h3>Answer Review</h3>
    <?php foreach ($questions as $index => $question): ?>
        <?php
        $student_answer = '';
        foreach ($submission['answers'] ?? [] as $ans) {
            if ($ans['q_index'] == $index) {
                $student_answer = $ans['answer'];
                break;
            }
        }
        $marks_received = $submission['question_marks'][$index] ?? 0;
        $is_correct = false;
        
        if ($ct['type'] === 'mcq') {
            $is_correct = $student_answer === ($question['correct_answer'] ?? '');
        }
        ?>
        <div style="margin-bottom: 30px; padding: 15px; border: 1px solid #e0e0e0; border-radius: 5px;">
            <h4>Question <?php echo $index + 1; ?> (<?php echo $question['marks']; ?> marks)</h4>
            <p><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
            
            <div style="margin-top: 15px;">
                <p><strong>Your Answer:</strong> 
                    <?php if ($ct['type'] === 'mcq'): ?>
                        <?php echo htmlspecialchars($student_answer); ?>
                        <?php if ($is_correct): ?>
                            <span style="color: green;">✓ Correct</span>
                        <?php else: ?>
                            <span style="color: red;">✗ Incorrect</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php echo nl2br(htmlspecialchars($student_answer)); ?>
                    <?php endif; ?>
                </p>
                
                <?php if ($ct['type'] === 'mcq'): ?>
                    <p><strong>Correct Answer:</strong> <?php echo htmlspecialchars($question['correct_answer'] ?? ''); ?></p>
                <?php endif; ?>
                
                <p><strong>Marks Obtained:</strong> <?php echo number_format($marks_received, 2); ?> / <?php echo $question['marks']; ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

