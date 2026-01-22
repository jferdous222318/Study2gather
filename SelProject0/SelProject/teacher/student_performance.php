<?php
/**
 * Student Performance Details
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Student Performance';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$students = $db->selectCollection('students');
$submissions = $db->selectCollection('ct_submissions');
$cts = $db->selectCollection('class_tests');

$student_id = $_GET['student_id'] ?? '';
if (!$student_id) {
    header('Location: students.php');
    exit;
}

$student = $students->findOne(['_id' => new MongoDB\BSON\ObjectId($student_id)]);
if (!$student) {
    header('Location: students.php');
    exit;
}

// Get all submissions
$all_submissions = $submissions->find([
    'student_id' => $student_id,
    'evaluated' => true
])->toArray();

// Calculate statistics
$total_cts = count($all_submissions);
$total_marks_obtained = 0;
$total_marks_possible = 0;
$topic_performance = [];
$chapter_performance = [];

foreach ($all_submissions as $submission) {
    $ct = $cts->findOne(['_id' => new MongoDB\BSON\ObjectId($submission['ct_id'])]);
    if (!$ct) continue;
    
    $total_marks_obtained += $submission['total_marks'] ?? 0;
    $total_marks_possible += $ct['total_marks'] ?? 0;
    
    // Analyze topic and chapter performance
    $questions = $ct['questions'] ?? [];
    foreach ($questions as $index => $question) {
        $chapter = $question['chapter'] ?? 'Unknown';
        $topic = $question['topic'] ?? 'Unknown';
        $marks_received = $submission['question_marks'][$index] ?? 0;
        $marks_possible = $question['marks'] ?? 0;
        
        if (!isset($chapter_performance[$chapter])) {
            $chapter_performance[$chapter] = ['obtained' => 0, 'possible' => 0];
        }
        $chapter_performance[$chapter]['obtained'] += $marks_received;
        $chapter_performance[$chapter]['possible'] += $marks_possible;
        
        if (!empty($topic)) {
            if (!isset($topic_performance[$topic])) {
                $topic_performance[$topic] = ['obtained' => 0, 'possible' => 0];
            }
            $topic_performance[$topic]['obtained'] += $marks_received;
            $topic_performance[$topic]['possible'] += $marks_possible;
        }
    }
}

$overall_percentage = $total_marks_possible > 0 ? ($total_marks_obtained / $total_marks_possible) * 100 : 0;
?>

<div class="card">
    <h3>Performance: <?php echo htmlspecialchars($student['name']); ?></h3>
    <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_id'] ?? ''); ?> | 
       <strong>Class:</strong> <?php echo htmlspecialchars($student['class'] ?? ''); ?></p>
</div>

<div class="grid">
    <div class="stat-card">
        <h4>Total CTs</h4>
        <div class="value"><?php echo $total_cts; ?></div>
    </div>
    <div class="stat-card">
        <h4>Overall Percentage</h4>
        <div class="value"><?php echo number_format($overall_percentage, 1); ?>%</div>
    </div>
    <div class="stat-card">
        <h4>Total Marks</h4>
        <div class="value"><?php echo number_format($total_marks_obtained, 1); ?> / <?php echo $total_marks_possible; ?></div>
    </div>
</div>

<div class="card">
    <h3>CT-wise Performance</h3>
    <?php if (empty($all_submissions)): ?>
        <p>No CTs completed yet.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>CT Title</th>
                    <th>Subject</th>
                    <th>Marks</th>
                    <th>Percentage</th>
                    <th>Date</th>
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
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ct['title'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></td>
                        <td><?php echo number_format($total_marks, 2); ?> / <?php echo $ct['total_marks']; ?></td>
                        <td><?php echo number_format($percentage, 2); ?>%</td>
                        <td><?php echo date('Y-m-d', $submission['submitted_at']->toDateTime()->getTimestamp()); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if (!empty($chapter_performance)): ?>
    <div class="card">
        <h3>Chapter-wise Weakness</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Chapter</th>
                    <th>Percentage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                uasort($chapter_performance, function($a, $b) {
                    $per_a = $a['possible'] > 0 ? ($a['obtained'] / $a['possible']) * 100 : 0;
                    $per_b = $b['possible'] > 0 ? ($b['obtained'] / $b['possible']) * 100 : 0;
                    return $per_a <=> $per_b;
                });
                foreach ($chapter_performance as $chapter => $data): 
                    $percentage = $data['possible'] > 0 ? ($data['obtained'] / $data['possible']) * 100 : 0;
                    $status = $percentage >= 70 ? 'Strong' : ($percentage >= 50 ? 'Average' : 'Weak');
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($chapter); ?></td>
                        <td><?php echo number_format($percentage, 2); ?>%</td>
                        <td>
                            <span style="color: <?php echo $percentage >= 70 ? 'green' : ($percentage >= 50 ? 'orange' : 'red'); ?>;">
                                <?php echo $status; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

