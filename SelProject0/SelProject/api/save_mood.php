<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

$db = Database::getInstance()->getDb();
$mood_collection = $db->selectCollection('student_moods');

$input = json_decode(file_get_contents('php://input'), true);

$mood_collection->insertOne([
    'student_id' => $_SESSION['user_id'],
    'mood' => $input['mood'],
    'emoji' => $input['emoji'],
    'date' => new MongoDB\BSON\UTCDateTime(),
    'timestamp' => date('Y-m-d H:i:s')
]);

echo json_encode(['success' => true]);
?>