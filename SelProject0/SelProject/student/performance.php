<?php
/**
 * Performance Analysis
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('student');

$page_title = 'Performance Analysis';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$submissions = $db->selectCollection('ct_submissions');
$cts = $db->selectCollection('class_tests');
$student_id = $_SESSION['user_id'];

// Get all evaluated submissions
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

<?php if (!empty($chapter_performance)): ?>
    <div class="card">
        <h3>Chapter-wise Performance</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Chapter</th>
                    <th>Marks Obtained</th>
                    <th>Marks Possible</th>
                    <th>Percentage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                arsort($chapter_performance);
                foreach ($chapter_performance as $chapter => $data): 
                    $percentage = $data['possible'] > 0 ? ($data['obtained'] / $data['possible']) * 100 : 0;
                    $status = $percentage >= 70 ? 'Strong' : ($percentage >= 50 ? 'Average' : 'Weak');
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($chapter); ?></td>
                        <td><?php echo number_format($data['obtained'], 2); ?></td>
                        <td><?php echo number_format($data['possible'], 2); ?></td>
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

<?php if (!empty($topic_performance)): ?>
    <div class="card">
        <h3>Topic-wise Performance</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Topic</th>
                    <th>Marks Obtained</th>
                    <th>Marks Possible</th>
                    <th>Percentage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                arsort($topic_performance);
                foreach ($topic_performance as $topic => $data): 
                    $percentage = $data['possible'] > 0 ? ($data['obtained'] / $data['possible']) * 100 : 0;
                    $status = $percentage >= 70 ? 'Strong' : ($percentage >= 50 ? 'Average' : 'Weak');
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($topic); ?></td>
                        <td><?php echo number_format($data['obtained'], 2); ?></td>
                        <td><?php echo number_format($data['possible'], 2); ?></td>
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

