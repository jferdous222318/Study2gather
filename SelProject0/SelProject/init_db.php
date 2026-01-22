<?php
/**
 * Database Initialization Script
 * Run this once to create default admin, teacher, and student accounts
 */
require_once 'config/config.php';
require_once 'config/database.php';

$db = Database::getInstance()->getDb();

echo "Initializing database...\n";

// Create collections
$collections = ['admins', 'teachers', 'students', 'courses', 'sections', 'class_tests', 'ct_submissions'];

foreach ($collections as $collection_name) {
    try {
        $db->createCollection($collection_name);
        echo "Created collection: $collection_name\n";
    } catch (Exception $e) {
        echo "Collection $collection_name might already exist: " . $e->getMessage() . "\n";
    }
}

// Create default admin
$admins = $db->selectCollection('admins');
$admin_exists = $admins->findOne(['username' => 'admin']);
if (!$admin_exists) {
    $admins->insertOne([
        'username' => 'admin',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'name' => 'System Administrator',
        'role' => 'admin',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    echo "Created default admin (username: admin, password: admin123)\n";
} else {
    echo "Admin already exists\n";
}

// Create default teacher
$teachers = $db->selectCollection('teachers');
$teacher_exists = $teachers->findOne(['username' => 'teacher1']);
if (!$teacher_exists) {
    $teachers->insertOne([
        'username' => 'teacher1',
        'password' => password_hash('teacher123', PASSWORD_DEFAULT),
        'name' => 'John Teacher',
        'teacher_id' => 'T001',
        'role' => 'teacher',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    echo "Created default teacher (username: teacher1, password: teacher123)\n";
} else {
    echo "Teacher already exists\n";
}

// Create teacher Somik for Software Theory
$teacher_somik = $teachers->findOne(['username' => 'somik']);
if (!$teacher_somik) {
    $teachers->insertOne([
        'username' => 'somik',
        'password' => password_hash('somik123', PASSWORD_DEFAULT),
        'name' => 'Somik',
        'teacher_id' => 'T002',
        'role' => 'teacher',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    echo "Created teacher Somik (username: somik, password: somik123)\n";
} else {
    echo "Teacher Somik already exists\n";
}

// Create default student
$students = $db->selectCollection('students');
$student_exists = $students->findOne(['username' => 'student1']);
if (!$student_exists) {
    $students->insertOne([
        'username' => 'student1',
        'password' => password_hash('student123', PASSWORD_DEFAULT),
        'name' => 'Jane Student',
        'student_id' => 'S001',
        'class' => 'Class 10',
        'role' => 'student',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    echo "Created default student (username: student1, password: student123)\n";
} else {
    echo "Student already exists\n";
}

// Create courses collection
$courses = $db->selectCollection('courses');

// Check if Software Engineering Theory course exists
$course_exists = $courses->findOne(['code' => 'SE101']);
if (!$course_exists) {
    $courses->insertOne([
        'name' => 'Software Engineering Theory',
        'code' => 'SE101',
        'description' => 'Introduction to software engineering principles and practices',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    echo "Created course: Software Engineering Theory\n";
}

// Create sections collection
$sections = $db->selectCollection('sections');

// Check if Section A exists for Software Theory with Somik
$section_exists = $sections->findOne(['course_code' => 'SE101', 'section_name' => 'Section A']);
if (!$section_exists) {
    $sections->insertOne([
        'course_code' => 'SE101',
        'course_name' => 'Software Engineering Theory',
        'section_name' => 'Section A',
        'teacher_id' => 'T002',
        'teacher_name' => 'Somik',
        'students' => [],
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    echo "Created Section A for Software Engineering Theory assigned to Somik\n";
}

echo "\nDatabase initialization complete!\n";
echo "You can now login with:\n";
echo "- Admin: admin / admin123\n";
echo "- Teacher: teacher1 / teacher123\n";
echo "- Teacher: somik / somik123\n";
echo "- Student: student1 / student123\n";
?>