<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$db = Database::getInstance()->getDb();
$ctsColl = $db->selectCollection('class_tests');
$subsColl = $db->selectCollection('ct_submissions');
$sectionsColl = $db->selectCollection('sections');
$usersColl = $db->selectCollection('users');

$teacher_id = $_SESSION['user_id'];
$section_id = $_GET['section_id'] ?? '';

if (!$section_id) {
    echo "Section required.";
    exit;
}

// verify teacher is assigned to section
$section = $sectionsColl->findOne([
    '_id' => new MongoDB\BSON\ObjectId($section_id),
    'teachers' => $teacher_id
]);
if (!$section) {
    echo "Access denied or section not found.";
    exit;
}

// load CTs for this section
$ctsCursor = $ctsColl->find(['section_id' => new MongoDB\BSON\ObjectId($section_id)]);
$cts = iterator_to_array($ctsCursor);
if (empty($cts)) {
    echo "No class tests for this section.";
    exit;
}

// map CTs by id for quick lookup
$ctMap = [];
$ctIds = [];
foreach ($cts as $ct) {
    $ctMap[(string)$ct['_id']] = $ct;
    $ctIds[] = $ct['_id'];
}

// gather submissions for these CTs
$subsCursor = $subsColl->find(['ct_id' => ['$in' => $ctIds]]);
$studentTotals = []; // student_id => ['obtained'=>x,'max'=>y]
$topicTotals = [];   // topic => ['obtained'=>x,'max'=>y]

foreach ($subsCursor as $sub) {
    $ctIdStr = (string)$sub['ct_id'];
    if (!isset($ctMap[$ctIdStr])) continue;
    $ct = $ctMap[$ctIdStr];

    $student_id = $sub['student_id'];
    // ensure numeric totals exist
    if (!isset($studentTotals[$student_id])) $studentTotals[$student_id] = ['obtained' => 0, 'max' => 0, 'tests' => 0];

    $obtained = $sub['total_marks'] ?? 0;
    $max = $ct['total_marks'] ?? 0;
    $studentTotals[$student_id]['obtained'] += $obtained;
    $studentTotals[$student_id]['max'] += $max;
    $studentTotals[$student_id]['tests'] += 1;

    // topic-wise accumulate using question_marks and ct questions
    $qMarks = $sub['question_marks'] ?? [];
    $questions = $ct['questions'] ?? [];
    foreach ($questions as $i => $q) {
        $topic = trim($q['topic'] ?? 'Unspecified');
        $qMax = $q['marks'] ?? 0;
        $qObt = isset($qMarks[$i]) ? (float)$qMarks[$i] : 0.0;

        if (!isset($topicTotals[$topic])) $topicTotals[$topic] = ['obtained' => 0, 'max' => 0, 'attempts' => 0];
        $topicTotals[$topic]['obtained'] += $qObt;
        $topicTotals[$topic]['max'] += $qMax;
        $topicTotals[$topic]['attempts'] += 1;
    }
}

// render simple results
?>
<?php require_once '../includes/header.php'; ?>
<div class="card">
    <h3>Section Performance: <?php echo htmlspecialchars($section['name'] ?? ''); ?></h3>
</div>

<div class="card">
    <h4>Students</h4>
    <?php if (empty($studentTotals)): ?>
        <p>No submissions yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Student</th><th>Obtained</th><th>Max</th><th>Percentage</th><th>Tests</th></tr></thead>
            <tbody>
            <?php foreach ($studentTotals as $sid => $data): 
                // try to fetch student name (best-effort)
                $studentName = $sid;
                try {
                    $user = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($sid)]);
                    if ($user) $studentName = $user['name'] ?? $studentName;
                } catch (Exception $e) { /* id may be string; keep as-is */ }
                $percent = $data['max'] > 0 ? ($data['obtained'] / $data['max']) * 100 : 0;
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($studentName); ?></td>
                    <td><?php echo number_format($data['obtained'],2); ?></td>
                    <td><?php echo number_format($data['max'],2); ?></td>
                    <td><?php echo number_format($percent,2); ?>%</td>
                    <td><?php echo (int)$data['tests']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h4>Topic-wise Weakness (lower percentage = weaker)</h4>
    <?php if (empty($topicTotals)): ?>
        <p>No topic data yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Topic</th><th>Average Obtained</th><th>Average Max</th><th>Avg %</th></tr></thead>
            <tbody>
            <?php 
            // sort topics by ascending average %
            uasort($topicTotals, function($a, $b){
                $pa = $a['max'] > 0 ? ($a['obtained'] / $a['max']) * 100 : 0;
                $pb = $b['max'] > 0 ? ($b['obtained'] / $b['max']) * 100 : 0;
                return $pa <=> $pb;
            });
            foreach ($topicTotals as $topic => $t): 
                $avgPercent = $t['max'] > 0 ? ($t['obtained'] / $t['max']) * 100 : 0;
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($topic); ?></td>
                    <td><?php echo number_format($t['obtained'],2); ?></td>
                    <td><?php echo number_format($t['max'],2); ?></td>
                    <td><?php echo number_format($avgPercent,2); ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>