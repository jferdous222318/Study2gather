<?php
/**
 * Admin - Manage Students
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

$page_title = 'Manage Students';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$students = $db->selectCollection('students');

// Handle add student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_student') {
    $student_id = trim($_POST['student_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $trimester = trim($_POST['trimester'] ?? '');
    
    if ($student_id && $name && $username && $password) {
        // Check if username or student_id exists
        $existing = $students->findOne([
            '$or' => [
                ['username' => $username],
                ['student_id' => $student_id]
            ]
        ]);
        
        if ($existing) {
            $_SESSION['message'] = 'Username or Student ID already exists';
            $_SESSION['message_type'] = 'error';
        } else {
            try {
                $students->insertOne([
                    'student_id' => $student_id,
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'name' => $name,
                    'trimester' => $trimester,
                    'enrolled_courses' => [],
                    'enrolled_sections' => [],
                    'status' => 'active',
                    'role' => 'student',
                    'created_at' => new MongoDB\BSON\UTCDateTime()
                ]);
                
                $_SESSION['message'] = '✓ Student added successfully!';
                $_SESSION['message_type'] = 'success';
                header('Location: students.php');
                exit;
            } catch (Exception $e) {
                $_SESSION['message'] = 'Error adding student: ' . $e->getMessage();
                $_SESSION['message_type'] = 'error';
            }
        }
    } else {
        $_SESSION['message'] = 'All required fields must be filled';
        $_SESSION['message_type'] = 'error';
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    try {
        $students->deleteOne(['_id' => new MongoDB\BSON\ObjectId($delete_id)]);
        $_SESSION['message'] = '✓ Student deleted successfully!';
        $_SESSION['message_type'] = 'success';
        header('Location: students.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['message'] = 'Error deleting student';
        $_SESSION['message_type'] = 'error';
    }
}

// Get all students
$all_students = $students->find([], ['sort' => ['created_at' => -1]])->toArray();
?>

<style>
    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 20px;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .page-header h1 {
        font-size: 2em;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    .card h2 {
        margin-top: 0;
        color: #667eea;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 2px solid #e0e0e0;
        padding-bottom: 10px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
        color: #333;
    }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 1em;
        box-sizing: border-box;
    }

    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s ease;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .search-filter-bar {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .search-box {
        position: relative;
    }

    .search-box input {
        width: 100%;
        padding: 12px 40px 12px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1em;
        box-sizing: border-box;
    }

    .search-box input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
    }

    .search-icon {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 1.2em;
    }

    .students-table-container {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .students-table {
        width: 100%;
        border-collapse: collapse;
    }

    .students-table thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .students-table th {
        padding: 15px;
        text-align: left;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85em;
        letter-spacing: 0.5px;
    }

    .students-table td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
    }

    .students-table tbody tr {
        transition: background 0.2s ease;
    }

    .students-table tbody tr:hover {
        background: #f8f9fa;
    }

    .student-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.1em;
    }

    .student-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .student-name {
        font-weight: 600;
        color: #333;
        margin-bottom: 3px;
    }

    .student-id {
        color: #666;
        font-size: 0.9em;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 600;
    }

    .status-active {
        background: #d4edda;
        color: #155724;
    }

    .status-inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .actions-cell {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 8px 12px;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s ease;
        cursor: pointer;
        font-size: 0.85em;
    }

    .btn-enroll {
        background: #28a745;
        color: white;
    }

    .btn-enroll:hover {
        background: #218838;
    }

    .btn-view {
        background: #17a2b8;
        color: white;
    }

    .btn-view:hover {
        background: #138496;
    }

    .btn-edit {
        background: #007bff;
        color: white;
    }

    .btn-edit:hover {
        background: #0056b3;
    }

    .btn-delete {
        background: #dc3545;
        color: white;
    }

    .btn-delete:hover {
        background: #c82333;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .empty-state-icon {
        font-size: 5em;
        margin-bottom: 20px;
        opacity: 0.3;
    }

    .empty-state h3 {
        color: #666;
        margin-bottom: 10px;
    }

    .empty-state p {
        color: #999;
    }

    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 500;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .stats-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .stat-box {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        text-align: center;
    }

    .stat-number {
        font-size: 2.5em;
        font-weight: 700;
        color: #667eea;
        margin-bottom: 5px;
    }

    .stat-label {
        color: #666;
        font-size: 0.9em;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .no-results {
        text-align: center;
        padding: 40px;
        color: #999;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .actions-cell {
            flex-direction: column;
        }

        .btn-action {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="container">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
            <?php 
            echo htmlspecialchars($_SESSION['message']); 
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            ?>
        </div>
    <?php endif; ?>

    <div class="page-header">
        <h1>👥 Manage Students</h1>
    </div>

    <!-- ADD STUDENT FORM -->
    <div class="card">
        <h2>➕ Add New Student</h2>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="add_student">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Student ID *</label>
                    <input type="text" name="student_id" required placeholder="e.g., S001">
                </div>
                
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" required placeholder="e.g., John Doe">
                </div>
                
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required placeholder="e.g., student1">
                </div>
                
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required placeholder="Initial password">
                </div>
                
                <div class="form-group">
                    <label>Trimester</label>
                    <select name="trimester">
                        <option value="">Select Trimester</option>
                        <option value="1st Trimester">1st Trimester</option>
                        <option value="2nd Trimester">2nd Trimester</option>
                        <option value="3rd Trimester">3rd Trimester</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="margin-top: 15px;">
                ✅ Add Student
            </button>
        </form>
    </div>

    <!-- Statistics Summary -->
    <div class="stats-summary">
        <div class="stat-box">
            <div class="stat-number"><?php echo count($all_students); ?></div>
            <div class="stat-label">Total Students</div>
        </div>
        <div class="stat-box">
            <div class="stat-number">
                <?php echo count(array_filter($all_students, fn($s) => ($s['status'] ?? 'active') === 'active')); ?>
            </div>
            <div class="stat-label">Active Students</div>
        </div>
        <div class="stat-box">
            <div class="stat-number">
                <?php 
                $today = new DateTime();
                $new_count = 0;
                foreach ($all_students as $student) {
                    if (isset($student['created_at'])) {
                        $created = $student['created_at']->toDateTime();
                        $diff = $today->diff($created)->days;
                        if ($diff <= 7) $new_count++;
                    }
                }
                echo $new_count;
                ?>
            </div>
            <div class="stat-label">New This Week</div>
        </div>
    </div>

    <!-- Search and Filter Bar -->
    <div class="search-filter-bar">
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search by name, student ID, or username..." onkeyup="filterTable()">
            <span class="search-icon">🔍</span>
        </div>
    </div>

    <?php if (empty($all_students)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">👥</div>
            <h3>No Students Found</h3>
            <p>Add your first student using the form above.</p>
        </div>
    <?php else: ?>
        <div class="students-table-container">
            <table class="students-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Student ID</th>
                        <th>Username</th>
                        <th>Trimester</th>
                        <th>Enrolled Courses</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_students as $student): 
                        $student_id = (string)$student['_id'];
                        $initials = strtoupper(substr($student['name'] ?? 'U', 0, 1));
                        $status = $student['status'] ?? 'active';
                        $enrolled_count = count($student['enrolled_courses'] ?? []);
                    ?>
                        <tr>
                            <td>
                                <div class="student-info">
                                    <div class="student-avatar"><?php echo $initials; ?></div>
                                    <div>
                                        <div class="student-name"><?php echo htmlspecialchars($student['name'] ?? 'Unknown'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="student-id"><?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($student['username'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($student['trimester'] ?? 'N/A'); ?></td>
                            <td>
                                <span style="background: #e8f5e9; color: #2e7d32; padding: 5px 10px; border-radius: 15px; font-weight: 600; font-size: 0.85em;">
                                    <?php echo $enrolled_count; ?> course<?php echo $enrolled_count != 1 ? 's' : ''; ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $status; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                if (isset($student['created_at'])) {
                                    echo $student['created_at']->toDateTime()->format('M d, Y');
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <a href="enroll_student.php?id=<?php echo $student_id; ?>" class="btn-action btn-enroll" title="Enroll in Courses">
                                        <span>📚</span>
                                        <span>Enroll</span>
                                    </a>
                                    <a href="view_student.php?id=<?php echo $student_id; ?>" class="btn-action btn-view" title="View Details">
                                        <span>👁️</span>
                                        <span>View</span>
                                    </a>
                                    <a href="edit_student.php?id=<?php echo $student_id; ?>" class="btn-action btn-edit" title="Edit Student">
                                        <span>✏️</span>
                                        <span>Edit</span>
                                    </a>
                                    <a href="?delete=<?php echo $student_id; ?>" class="btn-action btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone.')" 
                                       title="Delete Student">
                                        <span>🗑️</span>
                                        <span>Delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
function filterTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('studentsTable');
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell) {
                const textValue = cell.textContent || cell.innerText;
                if (textValue.toLowerCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }

        if (found) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }

    // Check if no results
    let visibleRows = 0;
    for (let i = 1; i < rows.length; i++) {
        if (rows[i].style.display !== 'none') {
            visibleRows++;
        }
    }

    // Show/hide "no results" message
    const tableContainer = document.querySelector('.students-table-container');
    let noResults = document.querySelector('.no-results');
    
    if (visibleRows === 0 && filter !== '') {
        if (!noResults) {
            noResults = document.createElement('div');
            noResults.className = 'no-results';
            noResults.innerHTML = '<h3>No results found</h3><p>Try adjusting your search terms</p>';
            tableContainer.parentNode.insertBefore(noResults, tableContainer.nextSibling);
        }
        tableContainer.style.display = 'none';
    } else {
        if (noResults) {
            noResults.remove();
        }
        tableContainer.style.display = 'block';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>