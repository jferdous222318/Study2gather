<?php
/**
 * View Submission Details
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'View Submission';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$submissions = $db->selectCollection('ct_submissions');
$cts = $db->selectCollection('class_tests');
$students = $db->selectCollection('students');
$teacher_id = $_SESSION['user_id'];

$submission_id = $_GET['submission_id'] ?? '';
if (!$submission_id) {
    header('Location: my_cts.php');
    exit;
}

$submission = $submissions->findOne(['_id' => new MongoDB\BSON\ObjectId($submission_id)]);
if (!$submission) {
    header('Location: my_cts.php');
    exit;
}

$ct = $cts->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['ct_id'])]);
if (!$ct || $ct['teacher_id'] !== $teacher_id) {
    header('Location: my_cts.php');
    exit;
}

$student = $students->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['student_id'])]);
$subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
$questions = $ct['questions'] ?? [];

$total_marks = $submission['total_marks'] ?? 0;
$percentage = $ct['total_marks'] > 0 ? ($total_marks / $ct['total_marks']) * 100 : 0;
?>

<div class="card">
    <h3>Submission Details</h3>
    <p><strong>Student:</strong> <?php echo htmlspecialchars($student['name'] ?? 'N/A'); ?> | 
       <strong>CT:</strong> <?php echo htmlspecialchars($ct['title']); ?> | 
       <strong>Subject:</strong> <?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></p>
    <p><strong>Marks:</strong> <?php echo number_format($total_marks, 2); ?> / <?php echo $ct['total_marks']; ?> 
       (<?php echo number_format($percentage, 2); ?>%)</p>
</div>

<div class="card">
    <h3>Answers</h3>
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
        ?>
        <div style="margin-bottom: 30px; padding: 15px; border: 1px solid #e0e0e0; border-radius: 5px;">
            <h4>Question <?php echo $index + 1; ?> (<?php echo $question['marks']; ?> marks)</h4>
            <p><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
            
            <div style="margin-top: 15px;">
                <p><strong>Student Answer:</strong> <?php echo nl2br(htmlspecialchars($student_answer)); ?></p>
                <?php if ($ct['type'] === 'mcq'): ?>
                    <p><strong>Correct Answer:</strong> <?php echo htmlspecialchars($question['correct_answer'] ?? ''); ?></p>
                <?php endif; ?>
                <p><strong>Marks Obtained:</strong> <?php echo number_format($marks_received, 2); ?> / <?php echo $question['marks']; ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

