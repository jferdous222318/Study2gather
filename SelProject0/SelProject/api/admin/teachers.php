<?php
/**
 * REST API - Teacher Management
 * Endpoints:
 * GET    /api/admin/teachers.php           - List all teachers
 * POST   /api/admin/teachers.php           - Add new teacher
 * PUT    /api/admin/teachers.php?id=:id    - Update teacher
 * PATCH  /api/admin/teachers.php?id=:id    - Update teacher status
 * DELETE /api/admin/teachers.php?id=:id    - Soft delete teacher
 * PUT    /api/admin/teachers.php?id=:id&action=assign - Assign courses & sections
 */

header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Only allow admin access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = Database::getInstance()->getDb();
$usersColl = $db->selectCollection('users');
$coursesColl = $db->selectCollection('courses');
$sectionsColl = $db->selectCollection('sections');

$method = $_SERVER['REQUEST_METHOD'];
$teacher_id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;

// Parse JSON body for POST/PUT/PATCH
$input = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
}

try {
    switch ($method) {
        case 'GET':
            // GET /api/admin/teachers.php - List all teachers
            if (!$teacher_id) {
                $status_filter = $_GET['status'] ?? null;
                $query = ['role' => 'teacher'];
                
                if ($status_filter === 'active') {
                    $query['status'] = 'active';
                } elseif ($status_filter === 'inactive') {
                    $query['status'] = 'inactive';
                } else {
                    $query['status'] = ['$ne' => 'deleted'];
                }
                
                $teachers = iterator_to_array($usersColl->find($query));
                
                // Get courses and sections maps for enrichment
                $coursesMap = [];
                $sectionsMap = [];
                
                foreach ($teachers as $teacher) {
                    foreach ($teacher['assigned_courses'] ?? [] as $courseId) {
                        if (!isset($coursesMap[(string)$courseId])) {
                            $course = $coursesColl->findOne(['_id' => $courseId]);
                            if ($course) {
                                $coursesMap[(string)$courseId] = $course;
                            }
                        }
                    }
                    
                    foreach ($teacher['assigned_sections'] ?? [] as $sectionId) {
                        if (!isset($sectionsMap[(string)$sectionId])) {
                            $section = $sectionsColl->findOne(['_id' => $sectionId]);
                            if ($section) {
                                $sectionsMap[(string)$sectionId] = $section;
                            }
                        }
                    }
                }
                
                // Enrich teacher data
                $result = [];
                foreach ($teachers as $teacher) {
                    $courses = [];
                    foreach ($teacher['assigned_courses'] ?? [] as $courseId) {
                        $course = $coursesMap[(string)$courseId] ?? null;
                        if ($course) {
                            $courses[] = [
                                'id' => (string)$course['_id'],
                                'name' => $course['name'] ?? '',
                                'code' => $course['code'] ?? ''
                            ];
                        }
                    }
                    
                    $sections = [];
                    foreach ($teacher['assigned_sections'] ?? [] as $sectionId) {
                        $section = $sectionsMap[(string)$sectionId] ?? null;
                        if ($section) {
                            $sections[] = [
                                'id' => (string)$section['_id'],
                                'name' => $section['name'] ?? '',
                                'course_id' => (string)($section['course_id'] ?? '')
                            ];
                        }
                    }
                    
                    $result[] = [
                        'id' => (string)$teacher['_id'],
                        'name' => $teacher['name'] ?? '',
                        'email' => $teacher['email'] ?? '',
                        'username' => $teacher['username'] ?? '',
                        'department' => $teacher['department'] ?? '',
                        'status' => $teacher['status'] ?? 'active',
                        'assigned_courses' => $courses,
                        'assigned_sections' => $sections,
                        'created_at' => isset($teacher['created_at']) ? $teacher['created_at']->toDateTime()->format('Y-m-d H:i:s') : null,
                        'updated_at' => isset($teacher['updated_at']) ? $teacher['updated_at']->toDateTime()->format('Y-m-d H:i:s') : null
                    ];
                }
                
                echo json_encode(['success' => true, 'data' => $result]);
            } else {
                // GET single teacher
                $teacher = $usersColl->findOne([
                    '_id' => new MongoDB\BSON\ObjectId($teacher_id),
                    'role' => 'teacher'
                ]);
                
                if (!$teacher) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Teacher not found']);
                    exit;
                }
                
                echo json_encode(['success' => true, 'data' => [
                    'id' => (string)$teacher['_id'],
                    'name' => $teacher['name'] ?? '',
                    'email' => $teacher['email'] ?? '',
                    'username' => $teacher['username'] ?? '',
                    'department' => $teacher['department'] ?? '',
                    'status' => $teacher['status'] ?? 'active',
                    'assigned_courses' => array_map(function($id) { return (string)$id; }, $teacher['assigned_courses'] ?? []),
                    'assigned_sections' => array_map(function($id) { return (string)$id; }, $teacher['assigned_sections'] ?? [])
                ]]);
            }
            break;
            
        case 'POST':
            // POST /api/admin/teachers.php - Add new teacher
            $name = trim($input['name'] ?? '');
            $email = trim($input['email'] ?? '');
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? '';
            $department = trim($input['department'] ?? '');
            
            if (empty($name) || empty($email) || empty($username) || empty($password)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Name, email, username, and password are required']);
                exit;
            }
            
            // Check if email exists
            if ($usersColl->findOne(['email' => $email])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Email already exists']);
                exit;
            }
            
            // Check if username exists
            if ($usersColl->findOne(['username' => $username])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Username already exists']);
                exit;
            }
            
            $result = $usersColl->insertOne([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'department' => $department,
                'role' => 'teacher',
                'assigned_courses' => [],
                'assigned_sections' => [],
                'status' => 'active',
                'created_at' => new MongoDB\BSON\UTCDateTime(),
                'updated_at' => new MongoDB\BSON\UTCDateTime()
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Teacher added successfully',
                'data' => ['id' => (string)$result->getInsertedId()]
            ]);
            break;
            
        case 'PUT':
            // PUT /api/admin/teachers.php?id=:id - Update teacher
            // PUT /api/admin/teachers.php?id=:id&action=assign - Assign courses & sections
            if (!$teacher_id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Teacher ID is required']);
                exit;
            }
            
            if ($action === 'assign') {
                // Assign courses and sections
                $courseIds = $input['courses'] ?? [];
                $sectionIds = $input['sections'] ?? [];
                
                $courseObjectIds = array_map(function($id) {
                    return new MongoDB\BSON\ObjectId($id);
                }, $courseIds);
                
                $sectionObjectIds = array_map(function($id) {
                    return new MongoDB\BSON\ObjectId($id);
                }, $sectionIds);
                
                // Update teacher
                $usersColl->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($teacher_id)],
                    [
                        '$set' => [
                            'assigned_courses' => $courseObjectIds,
                            'assigned_sections' => $sectionObjectIds,
                            'updated_at' => new MongoDB\BSON\UTCDateTime()
                        ]
                    ]
                );
                
                // Update sections to include this teacher
                // First remove from all sections
                $sectionsColl->updateMany(
                    ['teachers' => new MongoDB\BSON\ObjectId($teacher_id)],
                    ['$pull' => ['teachers' => new MongoDB\BSON\ObjectId($teacher_id)]]
                );
                
                // Then add to assigned sections
                if (!empty($sectionObjectIds)) {
                    $sectionsColl->updateMany(
                        ['_id' => ['$in' => $sectionObjectIds]],
                        [
                            '$addToSet' => ['teachers' => new MongoDB\BSON\ObjectId($teacher_id)]
                        ]
                    );
                }
                
                echo json_encode(['success' => true, 'message' => 'Courses and sections assigned successfully']);
            } else {
                // Update teacher profile
                $name = trim($input['name'] ?? '');
                $email = trim($input['email'] ?? '');
                $username = trim($input['username'] ?? '');
                $department = trim($input['department'] ?? '');
                $password = $input['password'] ?? '';
                
                $teacher = $usersColl->findOne(['_id' => new MongoDB\BSON\ObjectId($teacher_id)]);
                if (!$teacher) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Teacher not found']);
                    exit;
                }
                
                $updateData = ['updated_at' => new MongoDB\BSON\UTCDateTime()];
                
                if (!empty($name)) $updateData['name'] = $name;
                if (!empty($email)) {
                    // Check if email exists (exclude current teacher)
                    $existing = $usersColl->findOne([
                        'email' => $email,
                        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($teacher_id)]
                    ]);
                    if ($existing) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'message' => 'Email already exists']);
                        exit;
                    }
                    $updateData['email'] = $email;
                }
                if (!empty($username)) {
                    // Check if username exists (exclude current teacher)
                    $existing = $usersColl->findOne([
                        'username' => $username,
                        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($teacher_id)]
                    ]);
                    if ($existing) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'message' => 'Username already exists']);
                        exit;
                    }
                    $updateData['username'] = $username;
                }
                if (isset($input['department'])) $updateData['department'] = $department;
                if (!empty($password)) {
                    $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
                }
                
                $usersColl->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($teacher_id)],
                    ['$set' => $updateData]
                );
                
                echo json_encode(['success' => true, 'message' => 'Teacher updated successfully']);
            }
            break;
            
        case 'PATCH':
            // PATCH /api/admin/teachers.php?id=:id - Update status
            if (!$teacher_id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Teacher ID is required']);
                exit;
            }
            
            $status = trim($input['status'] ?? '');
            if (!in_array($status, ['active', 'inactive'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Status must be "active" or "inactive"']);
                exit;
            }
            
            $usersColl->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($teacher_id)],
                [
                    '$set' => [
                        'status' => $status,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]
                ]
            );
            
            echo json_encode(['success' => true, 'message' => 'Teacher status updated successfully']);
            break;
            
        case 'DELETE':
            // DELETE /api/admin/teachers.php?id=:id - Soft delete
            if (!$teacher_id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Teacher ID is required']);
                exit;
            }
            
            $usersColl->updateOne(
                ['_id' => new MongoDB\BSON\ObjectId($teacher_id)],
                [
                    '$set' => [
                        'status' => 'deleted',
                        'deleted_at' => new MongoDB\BSON\UTCDateTime(),
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]
                ]
            );
            
            echo json_encode(['success' => true, 'message' => 'Teacher deleted successfully (soft delete)']);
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
