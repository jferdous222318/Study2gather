<?php
/**
 * Create CT
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Create CT';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$cts = $db->selectCollection('class_tests');
$subjects = $db->selectCollection('subjects');
$sectionsColl = $db->selectCollection('sections');
$coursesColl = $db->selectCollection('courses');
$teacher_id = $_SESSION['user_id'];

$message = '';
$message_type = '';

// Handle pre-filled data from calendar
$prefilled_date = $_GET['date'] ?? '';
$prefilled_time = $_GET['time'] ?? '';
$prefilled_section_id = $_GET['section_id'] ?? '';
$prefilled_title = $_GET['title'] ?? '';
$prefilled_description = $_GET['description'] ?? '';

// Get teacher's assigned sections
$sectionsCursor = $sectionsColl->find(['teachers' => $teacher_id]);
$assignedSections = iterator_to_array($sectionsCursor);

// Get teacher's assigned subjects (fallback)
$usersColl = $db->selectCollection('users');
$teacher = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($teacher_id), 'role' => 'teacher']);
$teacher_subjects = isset($teacher['subjects']) ? (array)$teacher['subjects'] : [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $title = $_POST['title'] ?? '';
        $section_id = $_POST['section_id'] ?? '';
        $subject_id = $_POST['subject_id'] ?? '';
        $class = $_POST['class'] ?? '';
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';
        $duration = (int)($_POST['duration'] ?? 60);
        $type = $_POST['type'] ?? 'mcq';
        $total_marks = (int)($_POST['total_marks'] ?? 100);
        $description = $_POST['description'] ?? '';
        
        // Validate section belongs to teacher
        if ($section_id) {
            $section = $sectionsColl->findOne([
                '_id' => new MongoDB\BSON\ObjectId($section_id),
                'teachers' => $teacher_id
            ]);
            
            if (!$section) {
                $message = 'Invalid section selected';
                $message_type = 'error';
            } else {
                // Combine date and time into scheduled_date
                $datetimeStr = $date . ' ' . $time;
                $scheduledDateTime = new DateTime($datetimeStr);
                
                $ct_data = [
                    'title' => $title,
                    'section_id' => $section_id,
                    'course_id' => $section['course_id'],
                    'subject_id' => $subject_id ?: null,
                    'class' => $class,
                    'teacher_id' => $teacher_id,
                    'scheduled_date' => new MongoDB\BSON\UTCDateTime($scheduledDateTime->getTimestamp() * 1000),
                    'description' => $description,
                    'duration' => $duration,
                    'type' => $type,
                    'total_marks' => $total_marks,
                    'status' => 'draft',
                    'questions' => [],
                    'created_at' => new MongoDB\BSON\UTCDateTime()
                ];
                
                $result = $cts->insertOne($ct_data);
                $ct_id = (string)$result->getInsertedId();
                
                $message = 'CT created successfully. <a href="add_questions.php?id=' . $ct_id . '">Add Questions</a>';
                $message_type = 'success';
            }
        } else {
            $message = 'Please select a section';
            $message_type = 'error';
        }
    }
}

// Get available subjects
$available_subjects = [];
if (!empty($teacher_subjects)) {
    $all_subjects = $subjects->find([])->toArray();
    foreach ($all_subjects as $subject) {
        if (in_array($subject['name'], $teacher_subjects)) {
            $available_subjects[] = $subject;
        }
    }
}

// Group sections by course for dropdown
$sectionsByCourse = [];
foreach ($assignedSections as $section) {
    $courseId = (string)($section['course_id'] ?? '');
    if (!isset($sectionsByCourse[$courseId])) {
        $course = $coursesColl->findOne(['_id' => new MongoDB\BSON\ObjectId($courseId)]);
        $sectionsByCourse[$courseId] = [
            'course' => $course,
            'sections' => []
        ];
    }
    $sectionsByCourse[$courseId]['sections'][] = $section;
}
?>

<?php if ($message): ?>
    <div class="alert-modern alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <div class="alert-icon">
            <?php if ($message_type === 'success'): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            <?php endif; ?>
        </div>
        <div class="alert-content">
            <?php echo $message; ?>
        </div>
    </div>
<?php endif; ?>

<div class="create-ct-container">
    <div class="ct-form-card">
        <div class="ct-form-header">
            <div class="ct-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                    <polyline points="10 9 9 9 8 9"/>
                </svg>
            </div>
            <div class="ct-header-text">
                <h2>Create New Class Test</h2>
                <p>Fill in the details below to create a new CT for your students</p>
            </div>
        </div>

        <form method="POST" action="" class="ct-form" id="ctForm">
            <input type="hidden" name="action" value="create">
            
            <div class="form-row">
                <div class="form-group-modern full-width">
                    <label for="title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        CT Title
                    </label>
                    <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($prefilled_title); ?>" placeholder="e.g., Midterm Examination - Mathematics" required>
                    <span class="form-hint">Give your class test a descriptive title</span>
                </div>
            </div>

            <div class="form-row two-cols">
                <div class="form-group-modern">
                    <label for="section_id">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        Course & Section *
                    </label>
                    <select name="section_id" id="section_id" required>
                        <option value="">Select Course & Section</option>
                        <?php foreach ($sectionsByCourse as $courseId => $data): 
                            $course = $data['course'];
                            $secs = $data['sections'];
                            foreach ($secs as $sec):
                                $selected = $prefilled_section_id && (string)$sec['_id'] === $prefilled_section_id ? 'selected' : '';
                        ?>
                            <option value="<?php echo (string)$sec['_id']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($course['name'] ?? ''); ?> (<?php echo htmlspecialchars($course['code'] ?? ''); ?>) - Section <?php echo htmlspecialchars($sec['name'] ?? ''); ?>
                            </option>
                        <?php endforeach; endforeach; ?>
                    </select>
                    <span class="form-hint">Select the course and section for this CT</span>
                </div>

                <div class="form-group-modern">
                    <label for="subject_id">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                        Subject (Optional)
                    </label>
                    <select name="subject_id" id="subject_id">
                        <option value="">Select Subject (Optional)</option>
                        <?php foreach ($available_subjects as $subject): ?>
                            <option value="<?php echo $subject['_id']; ?>">
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group-modern full-width">
                    <label for="description">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        Description
                    </label>
                    <textarea name="description" id="description" placeholder="Short description of the CT..." style="min-height: 80px;"><?php echo htmlspecialchars($prefilled_description); ?></textarea>
                </div>
            </div>

            <div class="form-row three-cols">
                <div class="form-group-modern">
                    <label for="date">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        Date
                    </label>
                    <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($prefilled_date); ?>" required>
                </div>

                <div class="form-group-modern">
                    <label for="time">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        Time
                    </label>
                    <input type="time" name="time" id="time" value="<?php echo htmlspecialchars($prefilled_time); ?>" required>
                </div>

                <div class="form-group-modern">
                    <label for="duration">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        Duration (min)
                    </label>
                    <input type="number" name="duration" id="duration" value="60" min="1" required>
                </div>
            </div>

            <div class="form-row two-cols">
                <div class="form-group-modern">
                    <label for="total_marks">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="9 11 12 14 22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                        Total Marks
                    </label>
                    <input type="number" name="total_marks" id="total_marks" value="100" min="1" required>
                </div>

                <div class="form-group-modern">
                    <label for="type">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>
                        Test Type
                    </label>
                    <select name="type" id="type" required>
                        <option value="mcq">📝 MCQ (Multiple Choice)</option>
                        <option value="written">✍️ Written</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="window.location.href='my_cts.php'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Cancel
                </button>
                <button type="submit" class="btn-primary-modern">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="9 11 12 14 22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    Create Class Test
                </button>
            </div>
        </form>
    </div>

    <div class="ct-info-sidebar">
        <div class="info-card">
            <div class="info-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </div>
            <h3>Quick Guide</h3>
            <ul class="info-list">
                <li>📋 Create a CT by filling in basic information</li>
                <li>❓ Add questions after creating the CT</li>
                <li>📊 Set total marks and duration carefully</li>
                <li>⏰ Schedule CT date and time in advance</li>
                <li>✅ Review all details before submission</li>
            </ul>
        </div>

        <div class="info-card stats-card">
            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Total CTs</span>
                    <span class="stat-value"><?php echo $cts->countDocuments(['teacher_id' => $teacher_id]); ?></span>
                </div>
            </div>

            <div class="stat-item">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Subjects</span>
                    <span class="stat-value"><?php echo count($available_subjects); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Set minimum date to today
document.getElementById('date').min = new Date().toISOString().split('T')[0];

// Form validation with visual feedback
document.getElementById('ctForm').addEventListener('submit', function(e) {
    const inputs = this.querySelectorAll('input[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value) {
            isValid = false;
            input.classList.add('error');
            input.addEventListener('input', function() {
                this.classList.remove('error');
            });
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fill in all required fields');
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

