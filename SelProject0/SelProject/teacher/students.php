<?php
/**
 * View Students
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'View Students';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$students = $db->selectCollection('students');
$teacher_id = $_SESSION['user_id'];

// Get teacher's classes
$teacher = $db->selectCollection('teachers')->findOne(['_id' => new MongoDB\BSON\ObjectId($teacher_id)]);
$teacher_classes = $teacher['classes'] ?? [];

// Filter students by teacher's classes
$filter = [];
if (!empty($teacher_classes)) {
    $filter = ['class' => ['$in' => $teacher_classes]];
}

$all_students = $students->find($filter)->toArray();
?>

<div class="card">
    <h3>Students</h3>
    <?php if (empty($all_students)): ?>
        <p>No students found in your assigned classes.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Class</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_students as $student): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student['student_id'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($student['name'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($student['class'] ?? ''); ?></td>
                        <td>
                            <a href="student_performance.php?student_id=<?php echo $student['_id']; ?>" class="btn btn-primary btn-sm">View Performance</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>

