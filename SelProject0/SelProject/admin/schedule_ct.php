<?php
/**
 * Schedule CT
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Schedule CT';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$cts = $db->selectCollection('class_tests');
$teachers = $db->selectCollection('teachers');
$subjects = $db->selectCollection('subjects');

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'schedule') {
        $title = $_POST['title'] ?? '';
        $subject_id = $_POST['subject_id'] ?? '';
        $class = $_POST['class'] ?? '';
        $teacher_id = $_POST['teacher_id'] ?? '';
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';
        $duration = (int)($_POST['duration'] ?? 60);
        $type = $_POST['type'] ?? 'mcq';
        
        $cts->insertOne([
            'title' => $title,
            'subject_id' => $subject_id,
            'class' => $class,
            'teacher_id' => $teacher_id,
            'date' => $date,
            'time' => $time,
            'duration' => $duration,
            'type' => $type,
            'status' => 'scheduled',
            'created_at' => new MongoDB\BSON\UTCDateTime()
        ]);
        
        $message = 'CT scheduled successfully';
        $message_type = 'success';
    }
}

// Get all data
$all_teachers = $teachers->find([])->toArray();
$all_subjects = $subjects->find([])->toArray();
$all_cts = $cts->find([])->toArray();
?>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Schedule New CT</h3>
    <form method="POST" action="">
        <input type="hidden" name="action" value="schedule">
        <div class="form-group">
            <label>CT Title</label>
            <input type="text" name="title" required>
        </div>
        <div class="form-group">
            <label>Subject</label>
            <select name="subject_id" required>
                <option value="">Select Subject</option>
                <?php foreach ($all_subjects as $subject): ?>
                    <option value="<?php echo $subject['_id']; ?>">
                        <?php echo htmlspecialchars($subject['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Trimester</label>
            <input type="text" name="class" placeholder="e.g., Class 10" required>
        </div>
        <div class="form-group">
            <label>Teacher</label>
            <select name="teacher_id" required>
                <option value="">Select Teacher</option>
                <?php foreach ($all_teachers as $teacher): ?>
                    <option value="<?php echo $teacher['_id']; ?>">
                        <?php echo htmlspecialchars($teacher['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" required>
        </div>
        <div class="form-group">
            <label>Time</label>
            <input type="time" name="time" required>
        </div>
        <div class="form-group">
            <label>Duration (minutes)</label>
            <input type="number" name="duration" value="60" min="1" required>
        </div>
        <div class="form-group">
            <label>Type</label>
            <select name="type" required>
                <option value="mcq">MCQ</option>
                <option value="written">Written</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Schedule CT</button>
    </form>
</div>

<div class="card">
    <h3>Scheduled CTs</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Subject</th>
                <th>Class</th>
                <th>Teacher</th>
                <th>Date</th>
                <th>Time</th>
                <th>Duration</th>
                <th>Type</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_cts as $ct): ?>
                <?php
                $subject = $subjects->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['subject_id'])]);
                $teacher = $teachers->findOne(['_id' => new MongoDB\BSON\ObjectId($ct['teacher_id'])]);
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($ct['title'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($subject['name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($ct['class'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($teacher['name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($ct['date'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($ct['time'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($ct['duration'] ?? 0); ?> min</td>
                    <td><?php echo strtoupper($ct['type'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($ct['status'] ?? 'scheduled'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>

