<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

$db = Database::getInstance()->getDb();
$routine_collection = $db->selectCollection('student_routines');

$input = json_decode(file_get_contents('php://input'), true);

$routine_collection->updateOne(
    ['student_id' => $_SESSION['user_id']],
    ['$set' => [
        'wake_time' => $input['wake_time'],
        'sleep_time' => $input['sleep_time'],
        'productive_time' => $input['productive_time'],
        'energy_level' => $input['energy_level'],
        'study_goals' => $input['study_goals'],
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]],
    ['upsert' => true]
);

echo json_encode(['success' => true]);
?>