<?php
/**
 * Add Questions to CT
 * Complete rewrite with new question structure and API integration
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('teacher');

$page_title = 'Add Questions';
require_once '../includes/header.php';

$db = Database::getInstance()->getDb();
$ctsColl = $db->selectCollection('class_tests');
$sectionsColl = $db->selectCollection('sections');
$coursesColl = $db->selectCollection('courses');
$questionsColl = $db->selectCollection('questions');
$subjectsColl = $db->selectCollection('subjects');
$teacher_id = $_SESSION['user_id'];

$ct_id = $_GET['id'] ?? '';
if (!$ct_id) {
    header('Location: create_ct.php');
    exit;
}

// Get CT and verify authorization
$ct = $ctsColl->findOne(['_id' => new MongoDB\BSON\ObjectId($ct_id)]);
if (!$ct || $ct['teacher_id'] !== $teacher_id) {
    header('Location: create_ct.php');
    exit;
}

// Get section and course
$section_id = $ct['section_id'] ?? null;
$course_id = $ct['course_id'] ?? null;

if (!$section_id || !$course_id) {
    header('Location: create_ct.php');
    exit;
}

$section = $sectionsColl->findOne([
    '_id' => new MongoDB\BSON\ObjectId($section_id),
    'teachers' => $teacher_id
]);

if (!$section) {
    header('Location: create_ct.php');
    exit;
}

$course = $coursesColl->findOne(['_id' => new MongoDB\BSON\ObjectId($course_id)]);
if (!$course) {
    header('Location: create_ct.php');
    exit;
}

// Check if CT has started (to determine if questions can be edited)
$canEdit = true;
if (isset($ct['scheduled_date'])) {
    $now = new DateTime();
    $scheduledDate = $ct['scheduled_date'];
    if ($scheduledDate instanceof MongoDB\BSON\UTCDateTime) {
        $scheduledDate = $scheduledDate->toDateTime();
    }
    $canEdit = $now < $scheduledDate;
}

// Get all questions for this CT from questions collection
$questions = iterator_to_array($questionsColl->find([
    'ctId' => new MongoDB\BSON\ObjectId($ct_id)
]));

// Get topics from subject if available (for topic dropdown)
$subject_id = $ct['subject_id'] ?? null;
$topics = [];
$chapters = [];

if ($subject_id) {
    $subject = $subjectsColl->findOne(['_id' => new MongoDB\BSON\ObjectId($subject_id)]);
    if ($subject) {
        $chapters = $subject['chapters'] ?? [];
        // Extract all topics from chapters
        foreach ($chapters as $chapter) {
            $chapterTopics = $chapter['topics'] ?? [];
            foreach ($chapterTopics as $topic) {
                if (!empty($topic) && !in_array($topic, $topics)) {
                    $topics[] = $topic;
                }
            }
        }
    }
}

$message = '';
$message_type = '';

// Handle publish action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'publish') {
    $ctsColl->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($ct_id)],
        ['$set' => ['status' => 'published']]
    );
    $message = 'CT published successfully';
    $message_type = 'success';
    $ct = $ctsColl->findOne(['_id' => new MongoDB\BSON\ObjectId($ct_id)]);
}
?>

<style>
    .question-form-container {
        max-width: 1000px;
        margin: 0 auto;
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 30px;
    }

    .form-header {
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #eee;
    }

    .form-header h2 {
        margin: 0 0 10px 0;
        color: #333;
    }

    .form-header .ct-info {
        color: #666;
        font-size: 0.95em;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 1em;
        transition: border-color 0.3s ease;
        font-family: inherit;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #667eea;
    }

    .form-group textarea {
        min-height: 100px;
        resize: vertical;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    .form-row.three-cols {
        grid-template-columns: repeat(3, 1fr);
    }

    .mcq-options {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-top: 15px;
    }

    .option-item {
        margin-bottom: 15px;
    }

    .option-item label {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .option-item input[type="radio"] {
        width: auto;
        margin: 0;
    }

    .option-item input[type="text"] {
        flex: 1;
    }

    .image-upload-area {
        border: 2px dashed #667eea;
        border-radius: 8px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #f8f9fa;
    }

    .image-upload-area:hover {
        background: #e9ecef;
        border-color: #5568d3;
    }

    .image-upload-area.has-image {
        border-style: solid;
        padding: 15px;
    }

    .image-preview {
        max-width: 100%;
        max-height: 300px;
        border-radius: 5px;
        margin-top: 15px;
        display: none;
    }

    .image-preview.show {
        display: block;
    }

    .btn {
        padding: 12px 25px;
        border: none;
        border-radius: 5px;
        font-size: 1em;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
    }

    .btn-primary:disabled {
        background: #ccc;
        cursor: not-allowed;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .btn-danger {
        background: #dc3545;
        color: white;
    }

    .btn-danger:hover {
        background: #c82333;
    }

    .questions-list {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .question-item {
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 15px;
        transition: all 0.3s ease;
    }

    .question-item:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .question-item.locked {
        opacity: 0.7;
        background: #f8f9fa;
    }

    .question-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
    }

    .question-text {
        font-size: 1.1em;
        font-weight: 500;
        color: #333;
        margin-bottom: 10px;
    }

    .question-meta {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        font-size: 0.9em;
        color: #666;
    }

    .question-meta span {
        padding: 4px 10px;
        background: #e7f3ff;
        border-radius: 4px;
    }

    .question-image {
        max-width: 200px;
        max-height: 150px;
        border-radius: 5px;
        margin-top: 10px;
    }

    .alert {
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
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

    .alert-info {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }

    .required {
        color: #dc3545;
    }
</style>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if (!$canEdit): ?>
    <div class="alert alert-info">
        ⚠️ <strong>CT has started.</strong> Questions cannot be modified after the CT has started.
    </div>
<?php endif; ?>

<div class="question-form-container">
    <div class="form-header">
        <h2>📝 Add Question</h2>
        <div class="ct-info">
            <strong>CT:</strong> <?php echo htmlspecialchars($ct['title'] ?? ''); ?> | 
            <strong>Course:</strong> <?php echo htmlspecialchars($course['name'] ?? ''); ?> (<?php echo htmlspecialchars($course['code'] ?? ''); ?>) | 
            <strong>Section:</strong> <?php echo htmlspecialchars($section['name'] ?? ''); ?>
        </div>
    </div>

    <form id="questionForm" enctype="multipart/form-data">
        <!-- Hidden fields -->
        <input type="hidden" name="ctId" value="<?php echo (string)$ct['_id']; ?>">
        <input type="hidden" name="courseId" value="<?php echo (string)$course['_id']; ?>">
        <input type="hidden" name="sectionId" value="<?php echo (string)$section['_id']; ?>">

        <div class="form-group">
            <label for="questionText">Question Text <span class="required">*</span></label>
            <textarea name="questionText" id="questionText" placeholder="Enter your question here..." required></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="questionType">Question Type <span class="required">*</span></label>
                <select name="questionType" id="questionType" required>
                    <option value="">Select Type</option>
                    <option value="MCQ">📝 MCQ (Multiple Choice)</option>
                    <option value="Written">✍️ Written</option>
                </select>
            </div>

            <div class="form-group">
                <label for="marks">Marks <span class="required">*</span></label>
                <input type="number" name="marks" id="marks" min="1" value="1" required>
            </div>

            <div class="form-group">
                <label for="difficulty">Difficulty <span class="required">*</span></label>
                <select name="difficulty" id="difficulty" required>
                    <option value="">Select Difficulty</option>
                    <option value="Easy">🟢 Easy</option>
                    <option value="Medium">🟡 Medium</option>
                    <option value="Hard">🔴 Hard</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="topic">Topic</label>
            <?php if (!empty($topics)): ?>
                <select name="topic" id="topic">
                    <option value="">Select Topic</option>
                    <?php foreach ($topics as $topic): ?>
                        <option value="<?php echo htmlspecialchars($topic); ?>"><?php echo htmlspecialchars($topic); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="text" name="topic" id="topic" placeholder="Enter topic name">
            <?php endif; ?>
            <input type="hidden" name="topicId" id="topicId" value="">
        </div>

        <!-- MCQ Options (shown conditionally) -->
        <div id="mcqOptions" style="display: none;">
            <div class="mcq-options">
                <h3 style="margin-top: 0;">MCQ Options</h3>
                
                <div class="option-item">
                    <label>
                        <input type="radio" name="correctAnswer" value="0" required>
                        <strong>Option A:</strong>
                        <input type="text" name="option0" placeholder="Enter option A" style="margin-left: 10px;">
                    </label>
                </div>
                
                <div class="option-item">
                    <label>
                        <input type="radio" name="correctAnswer" value="1" required>
                        <strong>Option B:</strong>
                        <input type="text" name="option1" placeholder="Enter option B" style="margin-left: 10px;">
                    </label>
                </div>
                
                <div class="option-item">
                    <label>
                        <input type="radio" name="correctAnswer" value="2" required>
                        <strong>Option C:</strong>
                        <input type="text" name="option2" placeholder="Enter option C" style="margin-left: 10px;">
                    </label>
                </div>
                
                <div class="option-item">
                    <label>
                        <input type="radio" name="correctAnswer" value="3" required>
                        <strong>Option D:</strong>
                        <input type="text" name="option3" placeholder="Enter option D" style="margin-left: 10px;">
                    </label>
                </div>
            </div>
        </div>

        <!-- Image Upload -->
        <div class="form-group">
            <label for="image">Question Image (Optional)</label>
            <div class="image-upload-area" onclick="document.getElementById('imageInput').click()">
                <input type="file" name="image" id="imageInput" accept="image/jpeg,image/jpg,image/png" style="display: none;">
                <div id="uploadText">
                    <p>📷 Click to upload image (JPG, PNG - Max 2MB)</p>
                    <p style="font-size: 0.9em; color: #999;">or drag and drop</p>
                </div>
                <img id="imagePreview" class="image-preview" alt="Preview">
            </div>
        </div>

        <div style="display: flex; gap: 15px; margin-top: 25px;">
            <button type="submit" class="btn btn-primary" <?php echo $canEdit ? '' : 'disabled'; ?>>
                ➕ Add Question
            </button>
            <button type="reset" class="btn btn-secondary">🔄 Reset Form</button>
        </div>
    </form>
</div>

<div class="questions-list">
    <h2 style="margin-top: 0;">📋 Questions (<?php echo count($questions); ?>)</h2>
    
    <?php if (empty($questions)): ?>
        <p style="text-align: center; color: #999; padding: 40px;">No questions added yet. Start by adding your first question above.</p>
    <?php else: ?>
        <div id="questionsContainer">
            <?php foreach ($questions as $index => $q): ?>
                <div class="question-item <?php echo $canEdit ? '' : 'locked'; ?>">
                    <div class="question-header">
                        <div>
                            <div class="question-text">
                                <strong>Q<?php echo $index + 1; ?>:</strong> <?php echo htmlspecialchars($q['questionText'] ?? ''); ?>
                            </div>
                            <?php if (isset($q['imageUrl']) && $q['imageUrl']): ?>
                                <img src="../<?php echo htmlspecialchars($q['imageUrl']); ?>" alt="Question Image" class="question-image">
                            <?php endif; ?>
                        </div>
                        <?php if ($canEdit): ?>
                            <button class="btn btn-danger btn-sm" onclick="deleteQuestion('<?php echo (string)$q['_id']; ?>')">🗑️ Delete</button>
                        <?php endif; ?>
                    </div>
                    <div class="question-meta">
                        <span><strong>Type:</strong> <?php echo htmlspecialchars($q['questionType'] ?? ''); ?></span>
                        <span><strong>Marks:</strong> <?php echo $q['marks'] ?? 0; ?></span>
                        <span><strong>Difficulty:</strong> <?php echo htmlspecialchars($q['difficulty'] ?? ''); ?></span>
                        <?php if (!empty($q['topic'])): ?>
                            <span><strong>Topic:</strong> <?php echo htmlspecialchars($q['topic']); ?></span>
                        <?php endif; ?>
                        <?php if ($q['questionType'] === 'MCQ' && isset($q['options'])): ?>
                            <span><strong>Correct:</strong> Option <?php echo chr(65 + ($q['correctAnswer'] ?? 0)); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($q['questionType'] === 'MCQ' && isset($q['options'])): ?>
                        <div style="margin-top: 10px; padding-left: 20px;">
                            <?php foreach ($q['options'] as $optIndex => $option): ?>
                                <div style="margin: 5px 0;">
                                    <?php echo chr(65 + $optIndex); ?>) <?php echo htmlspecialchars($option); ?>
                                    <?php if ($optIndex === ($q['correctAnswer'] ?? -1)): ?>
                                        <strong style="color: #28a745;">✓</strong>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($ct['status'] === 'draft' && !empty($questions)): ?>
        <form method="POST" style="margin-top: 30px; text-align: center;" onsubmit="return confirm('Publish this CT? Students will be able to see and take it.');">
            <input type="hidden" name="action" value="publish">
            <button type="submit" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1em;">
                📢 Publish CT
            </button>
        </form>
    <?php endif; ?>
</div>

<script>
// Show/hide MCQ options based on question type
document.getElementById('questionType').addEventListener('change', function() {
    const mcqOptions = document.getElementById('mcqOptions');
    const correctAnswerInputs = document.querySelectorAll('input[name="correctAnswer"]');
    const optionInputs = document.querySelectorAll('input[name^="option"]');
    
    if (this.value === 'MCQ') {
        mcqOptions.style.display = 'block';
        // Make options required only when MCQ is selected
        optionInputs.forEach(input => input.required = true);
        correctAnswerInputs.forEach(input => input.required = true);
    } else {
        mcqOptions.style.display = 'none';
        // Remove required when Written is selected
        optionInputs.forEach(input => input.required = false);
        correctAnswerInputs.forEach(input => input.required = false);
        // Clear radio selection
        correctAnswerInputs.forEach(input => input.checked = false);
    }
});

// Image preview
document.getElementById('imageInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid file type. Only JPG, JPEG, and PNG are allowed.');
            this.value = '';
            return;
        }
        
        // Validate file size (2MB)
        if (file.size > 2097152) {
            alert('File size exceeds 2MB limit.');
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            const uploadText = document.getElementById('uploadText');
            const uploadArea = document.querySelector('.image-upload-area');
            
            preview.src = e.target.result;
            preview.classList.add('show');
            uploadText.style.display = 'none';
            uploadArea.classList.add('has-image');
        };
        reader.readAsDataURL(file);
    }
});

// Handle form submission
document.getElementById('questionForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    <?php if (!$canEdit): ?>
        alert('Cannot add questions after CT has started.');
        return;
    <?php endif; ?>
    
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    // Validate MCQ options if MCQ is selected
    const questionType = document.getElementById('questionType').value;
    if (questionType === 'MCQ') {
        const optionInputs = Array.from(document.querySelectorAll('input[name^="option"]'));
        const correctAnswer = document.querySelector('input[name="correctAnswer"]:checked');
        
        // Check if all options are filled
        const allFilled = optionInputs.every(input => input.value.trim() !== '');
        if (!allFilled) {
            alert('Please fill in all 4 options for MCQ question.');
            return;
        }
        
        if (!correctAnswer) {
            alert('Please select the correct answer.');
            return;
        }
    }
    
    // Create FormData
    const formData = new FormData(form);
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.textContent = '⏳ Adding...';
    
    try {
        const response = await fetch('../api/teacher/questions.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ Question added successfully!');
            form.reset();
            document.getElementById('imagePreview').classList.remove('show');
            document.getElementById('uploadText').style.display = 'block';
            document.querySelector('.image-upload-area').classList.remove('has-image');
            document.getElementById('mcqOptions').style.display = 'none';
            
            // Reload page to show new question
            window.location.reload();
        } else {
            alert('❌ Error: ' + (result.message || 'Failed to add question'));
        }
    } catch (error) {
        alert('❌ Error: ' + error.message);
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
});

// Delete question
async function deleteQuestion(questionId) {
    if (!confirm('Are you sure you want to delete this question?')) {
        return;
    }
    
    try {
        const response = await fetch(`../api/teacher/questions.php?id=${questionId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ Question deleted successfully!');
            window.location.reload();
        } else {
            alert('❌ Error: ' + (result.message || 'Failed to delete question'));
        }
    } catch (error) {
        alert('❌ Error: ' + error.message);
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
