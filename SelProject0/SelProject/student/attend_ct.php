<?php
/**
 * Attend CT
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'Attend CT';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$cts = $db->selectCollection('class_tests');
$submissions = $db->selectCollection('ct_submissions');
$student_id = $_SESSION['user_id'];

$ct_id = $_GET['id'] ?? '';
if (!$ct_id) {
    header('Location: ct_schedule.php');
    exit;
}

$ct = $cts->findOne(['_id' => new MongoDB\BSON\ObjectId($ct_id)]);
if (!$ct) {
    header('Location: ct_schedule.php');
    exit;
}

// Check if already submitted
$existing_submission = $submissions->findOne(['ct_id' => $ct_id, 'student_id' => $student_id]);
if ($existing_submission) {
    header('Location: view_result.php?submission_id=' . $existing_submission['_id']);
    exit;
}

$questions = $ct['questions'] ?? [];
$duration = $ct['duration'] ?? 60; // in minutes

$message = '';
$message_type = '';

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
    $answers = $_POST['answers'] ?? [];
    $total_marks = 0;
    $question_marks = [];
    
    if ($ct['type'] === 'mcq') {
        // Auto-evaluate MCQ
        foreach ($questions as $index => $question) {
            $student_answer = $answers[$index] ?? '';
            $correct_answer = $question['correct_answer'] ?? '';
            
            if ($student_answer === $correct_answer) {
                $marks = $question['marks'] ?? 0;
                $total_marks += $marks;
                $question_marks[$index] = $marks;
            } else {
                $question_marks[$index] = 0;
            }
        }
    } else {
        // Written - marks will be evaluated by teacher
        foreach ($questions as $index => $question) {
            $question_marks[$index] = 0; // Will be updated by teacher
        }
    }
    
    // Format answers properly
    $formatted_answers = [];
    foreach ($answers as $index => $answer) {
        $formatted_answers[] = ['q_index' => (int)$index, 'answer' => $answer];
    }
    
    $submission_data = [
        'ct_id' => $ct_id,
        'student_id' => $student_id,
        'answers' => $formatted_answers,
        'question_marks' => $question_marks,
        'total_marks' => $total_marks,
        'evaluated' => $ct['type'] === 'mcq',
        'submitted_at' => new MongoDB\BSON\UTCDateTime()
    ];
    
    $submissions->insertOne($submission_data);
    
    $message = 'CT submitted successfully!';
    $message_type = 'success';
    
    // Redirect to result page
    $submission = $submissions->findOne(['ct_id' => $ct_id, 'student_id' => $student_id]);
    if ($submission) {
        header('Location: view_result.php?submission_id=' . $submission['_id']);
        exit;
    }
}

$subject = $db->selectCollection('subjects')->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <h3><?php echo htmlspecialchars($ct['title']); ?></h3>
    <p><strong>Subject:</strong> <?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?> | 
       <strong>Type:</strong> <?php echo strtoupper($ct['type']); ?> | 
       <strong>Duration:</strong> <?php echo $duration; ?> minutes | 
       <strong>Total Marks:</strong> <?php echo $ct['total_marks'] ?? 0; ?></p>
    <p id="timer" style="font-size: 24px; font-weight: bold; color: #667eea; margin-top: 10px;"></p>
</div>

<form method="POST" action="" id="ctForm" onsubmit="return confirm('Are you sure you want to submit? You cannot change answers after submission.');">
    <input type="hidden" name="action" value="submit">
    
    <?php foreach ($questions as $index => $question): ?>
        <div class="card">
            <h4>Question <?php echo $index + 1; ?> (<?php echo $question['marks']; ?> marks)</h4>
            <p><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
            
            <?php if ($ct['type'] === 'mcq'): ?>
                <div class="form-group">
                    <?php foreach (['A', 'B', 'C', 'D'] as $option): ?>
                        <label style="display: block; margin: 10px 0;">
                            <input type="radio" name="answers[<?php echo $index; ?>]" value="<?php echo $option; ?>" required>
                            <?php echo $option; ?>. <?php echo htmlspecialchars($question['options'][ord($option) - ord('A')] ?? ''); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <textarea name="answers[<?php echo $index; ?>]" rows="5" style="width: 100%;" required></textarea>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    
    <div class="card">
        <button type="submit" class="btn btn-success" style="font-size: 18px; padding: 15px 30px;">Submit CT</button>
    </div>
</form>

<script>
// Timer functionality
let duration = <?php echo $duration * 60; ?>; // Convert to seconds
const timerElement = document.getElementById('timer');

function updateTimer() {
    const minutes = Math.floor(duration / 60);
    const seconds = duration % 60;
    timerElement.textContent = `Time Remaining: ${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    if (duration <= 0) {
        alert('Time is up! Submitting automatically...');
        document.getElementById('ctForm').submit();
        return;
    }
    
    duration--;
    setTimeout(updateTimer, 1000);
}

updateTimer();
</script>

<?php require_once '../includes/footer.php'; ?>

