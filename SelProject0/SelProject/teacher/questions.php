<?php
/**
 * REST API - Question Management
 * Endpoints:
 * POST   /api/teacher/questions.php - Create new question
 * GET    /api/teacher/questions.php?ct_id=:id - Get questions for a CT
 * PUT    /api/teacher/questions.php?id=:id - Update question
 * DELETE /api/teacher/questions.php?id=:id - Delete question
 */

header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow authenticated teachers
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Teacher authentication required.']);
    exit;
}

$db = Database::getInstance()->getDb();
$questionsColl = $db->selectCollection('questions');
$ctsColl = $db->selectCollection('class_tests');
$sectionsColl = $db->selectCollection('sections');
$coursesColl = $db->selectCollection('courses');

$teacher_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$question_id = $_GET['id'] ?? null;
$ct_id = $_GET['ct_id'] ?? null;

// Image upload directory
$uploadDir = __DIR__ . '/../../uploads/questions/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

/**
 * Validate and upload image
 * @param array $file $_FILES array
 * @return array ['success' => bool, 'url' => string|null, 'error' => string|null]
 */
function uploadQuestionImage($file) {
    global $uploadDir;
    
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'url' => null, 'error' => 'No image uploaded or upload error'];
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'url' => null, 'error' => 'Invalid file type. Only JPG, JPEG, and PNG are allowed.'];
    }
    
    // Validate file size (2MB = 2097152 bytes)
    if ($file['size'] > 2097152) {
        return ['success' => false, 'url' => null, 'error' => 'File size exceeds 2MB limit.'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('q_', true) . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'url' => null, 'error' => 'Failed to save image.'];
    }
    
    // Return relative URL
    $imageUrl = 'uploads/questions/' . $filename;
    return ['success' => true, 'url' => $imageUrl, 'error' => null];
}

/**
 * Check if teacher can edit/delete question
 * Rules: Can only edit/delete if CT hasn't started yet
 */
function canEditQuestion($ct) {
    if (!isset($ct['scheduled_date'])) {
        return true; // CT not scheduled yet
    }
    
    $now = new DateTime();
    $scheduledDate = $ct['scheduled_date'];
    
    if ($scheduledDate instanceof MongoDB\BSON\UTCDateTime) {
        $scheduledDate = $scheduledDate->toDateTime();
    }
    
    return $now < $scheduledDate;
}

try {
    switch ($method) {
        case 'POST':
            // POST /api/teacher/questions.php - Create new question
            
            // Get form data (can be multipart/form-data for file uploads)
            $questionText = trim($_POST['questionText'] ?? '');
            $questionType = trim($_POST['questionType'] ?? '');
            $marks = (int)($_POST['marks'] ?? 0);
            $difficulty = trim($_POST['difficulty'] ?? '');
            $topicId = trim($_POST['topicId'] ?? '');
            $ctId = trim($_POST['ctId'] ?? '');
            $courseId = trim($_POST['courseId'] ?? '');
            $sectionId = trim($_POST['sectionId'] ?? '');
            
            // Validation
            if (empty($questionType) || !in_array($questionType, ['MCQ', 'Written'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid question type. Must be MCQ or Written.']);
                exit;
            }
            
            if ($marks <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Marks must be greater than 0.']);
                exit;
            }
            
            if (empty($difficulty) || !in_array($difficulty, ['Easy', 'Medium', 'Hard'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid difficulty. Must be Easy, Medium, or Hard.']);
                exit;
            }
            
            if (empty($ctId) || empty($courseId) || empty($sectionId)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'CT ID, Course ID, and Section ID are required.']);
                exit;
            }
            
            // Verify CT exists and teacher is authorized
            $ct = $ctsColl->findOne([
                '_id' => new MongoDB\BSON\ObjectId($ctId),
                'teacher_id' => $teacher_id
            ]);
            
            if (!$ct) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'CT not found or unauthorized.']);
                exit;
            }
            
            // Check if CT has started (can't add questions after CT starts)
            if (!canEditQuestion($ct)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Cannot add questions after CT has started.']);
                exit;
            }
            
            // Verify section belongs to teacher
            $section = $sectionsColl->findOne([
                '_id' => new MongoDB\BSON\ObjectId($sectionId),
                'teachers' => $teacher_id
            ]);
            
            if (!$section) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Section not found or unauthorized.']);
                exit;
            }
            
            // Handle image upload
            $imageUrl = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadQuestionImage($_FILES['image']);
                if (!$uploadResult['success']) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => $uploadResult['error']]);
                    exit;
                }
                $imageUrl = $uploadResult['url'];
            }
            
            // Build question data
            $questionData = [
                'questionText' => $questionText,
                'questionType' => $questionType,
                'marks' => $marks,
                'difficulty' => $difficulty,
                'topicId' => !empty($topicId) ? new MongoDB\BSON\ObjectId($topicId) : null,
                'topic' => trim($_POST['topic'] ?? ''), // Store topic name as string (fallback)
                'ctId' => new MongoDB\BSON\ObjectId($ctId),
                'courseId' => new MongoDB\BSON\ObjectId($courseId),
                'sectionId' => new MongoDB\BSON\ObjectId($sectionId),
                'teacherId' => new MongoDB\BSON\ObjectId($teacher_id),
                'imageUrl' => $imageUrl,
                'createdAt' => new MongoDB\BSON\UTCDateTime(),
                'updatedAt' => new MongoDB\BSON\UTCDateTime()
            ];
            
            // MCQ-specific fields
            if ($questionType === 'MCQ') {
                $options = [];
                $options[] = trim($_POST['option0'] ?? '');
                $options[] = trim($_POST['option1'] ?? '');
                $options[] = trim($_POST['option2'] ?? '');
                $options[] = trim($_POST['option3'] ?? '');
                
                // Validate options
                $validOptions = true;
                foreach ($options as $opt) {
                    if (empty($opt)) {
                        $validOptions = false;
                        break;
                    }
                }
                
                if (!$validOptions) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'All 4 options are required for MCQ questions.']);
                    exit;
                }
                
                $correctAnswer = (int)($_POST['correctAnswer'] ?? -1);
                if ($correctAnswer < 0 || $correctAnswer > 3) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Valid correct answer index (0-3) is required.']);
                    exit;
                }
                
                $questionData['options'] = $options;
                $questionData['correctAnswer'] = $correctAnswer;
            }
            // Written questions don't need correct answer
            
            // Insert question
            $result = $questionsColl->insertOne($questionData);
            $questionId = (string)$result->getInsertedId();
            
            // Update CT to include question reference (optional, for quick access)
            $ctsColl->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($ctId)],
                [
                    '$push' => ['questionIds' => new MongoDB\BSON\ObjectId($questionId)],
                    '$set' => ['updated_at' => new MongoDB\BSON\UTCDateTime()]
                ]
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Question created successfully',
                'data' => ['id' => $questionId, 'imageUrl' => $imageUrl]
            ]);
            break;
            
        case 'GET':
            // GET /api/teacher/questions.php?ct_id=:id - Get questions for a CT
            if (!$ct_id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'CT ID is required.']);
                exit;
            }
            
            // Verify CT belongs to teacher
            $ct = $ctsColl->findOne([
                '_id' => new MongoDB\BSON\ObjectId($ct_id),
                'teacher_id' => $teacher_id
            ]);
            
            if (!$ct) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'CT not found or unauthorized.']);
                exit;
            }
            
            // Get all questions for this CT
            $questions = iterator_to_array($questionsColl->find([
                'ctId' => new MongoDB\BSON\ObjectId($ct_id)
            ]));
            
            $result = [];
            foreach ($questions as $q) {
                $result[] = [
                    'id' => (string)$q['_id'],
                    'questionText' => $q['questionText'] ?? '',
                    'questionType' => $q['questionType'] ?? '',
                    'marks' => $q['marks'] ?? 0,
                    'difficulty' => $q['difficulty'] ?? '',
                    'topicId' => isset($q['topicId']) ? (string)$q['topicId'] : null,
                    'topic' => $q['topic'] ?? '',
                    'imageUrl' => $q['imageUrl'] ?? null,
                    'options' => $q['options'] ?? null,
                    'correctAnswer' => $q['correctAnswer'] ?? null,
                    'canEdit' => canEditQuestion($ct)
                ];
            }
            
            echo json_encode(['success' => true, 'data' => $result]);
            break;
            
        case 'PUT':
            // PUT /api/teacher/questions.php?id=:id - Update question
            if (!$question_id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Question ID is required.']);
                exit;
            }
            
            // Parse JSON body
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            
            $question = $questionsColl->findOne([
                '_id' => new MongoDB\BSON\ObjectId($question_id),
                'teacherId' => new MongoDB\BSON\ObjectId($teacher_id)
            ]);
            
            if (!$question) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Question not found or unauthorized.']);
                exit;
            }
            
            // Get CT to check if it has started
            $ct = $ctsColl->findOne(['_id' => $question['ctId']]);
            if (!$ct || !canEditQuestion($ct)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Cannot edit question after CT has started.']);
                exit;
            }
            
            // Update fields
            $updateData = ['updatedAt' => new MongoDB\BSON\UTCDateTime()];
            
            if (isset($input['questionText'])) $updateData['questionText'] = trim($input['questionText']);
            if (isset($input['marks'])) {
                $marks = (int)$input['marks'];
                if ($marks > 0) $updateData['marks'] = $marks;
            }
            if (isset($input['difficulty']) && in_array($input['difficulty'], ['Easy', 'Medium', 'Hard'])) {
                $updateData['difficulty'] = $input['difficulty'];
            }
            if (isset($input['topicId'])) {
                $updateData['topicId'] = !empty($input['topicId']) ? new MongoDB\BSON\ObjectId($input['topicId']) : null;
            }
            if (isset($input['topic'])) $updateData['topic'] = trim($input['topic']);
            
            // Handle image update
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                // Delete old image if exists
                if (isset($question['imageUrl']) && $question['imageUrl']) {
                    $oldImagePath = __DIR__ . '/../../' . $question['imageUrl'];
                    if (file_exists($oldImagePath)) {
                        @unlink($oldImagePath);
                    }
                }
                
                $uploadResult = uploadQuestionImage($_FILES['image']);
                if ($uploadResult['success']) {
                    $updateData['imageUrl'] = $uploadResult['url'];
                }
            }
            
            // MCQ-specific updates
            if ($question['questionType'] === 'MCQ') {
                if (isset($input['options']) && is_array($input['options'])) {
                    $updateData['options'] = $input['options'];
                }
                if (isset($input['correctAnswer']) && $input['correctAnswer'] >= 0 && $input['correctAnswer'] <= 3) {
                    $updateData['correctAnswer'] = (int)$input['correctAnswer'];
                }
            }
            
            $questionsColl->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($question_id)],
                ['$set' => $updateData]
            );
            
            echo json_encode(['success' => true, 'message' => 'Question updated successfully']);
            break;
            
        case 'DELETE':
            // DELETE /api/teacher/questions.php?id=:id - Delete question
            if (!$question_id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Question ID is required.']);
                exit;
            }
            
            $question = $questionsColl->findOne([
                '_id' => new MongoDB\BSON\ObjectId($question_id),
                'teacherId' => new MongoDB\BSON\ObjectId($teacher_id)
            ]);
            
            if (!$question) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Question not found or unauthorized.']);
                exit;
            }
            
            // Get CT to check if it has started
            $ct = $ctsColl->findOne(['_id' => $question['ctId']]);
            if (!$ct || !canEditQuestion($ct)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Cannot delete question after CT has started.']);
                exit;
            }
            
            // Delete image if exists
            if (isset($question['imageUrl']) && $question['imageUrl']) {
                $imagePath = __DIR__ . '/../../' . $question['imageUrl'];
                if (file_exists($imagePath)) {
                    @unlink($imagePath);
                }
            }
            
            // Remove question ID from CT
            $ctsColl->updateOne(
                ['_id' => $question['ctId']],
                [
                    '$pull' => ['questionIds' => new MongoDB\BSON\ObjectId($question_id)]
                ]
            );
            
            // Delete question
            $questionsColl->deleteOne(['_id' => new MongoDB\BSON\ObjectId($question_id)]);
            
            echo json_encode(['success' => true, 'message' => 'Question deleted successfully']);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
