<?php
/**
 * Delete Teacher
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = $_POST['teacher_id'] ?? '';

    if ($teacher_id) {
        $db = Database::getInstance()->getDb();
        $usersColl = $db->selectCollection('users');
        $sectionsColl = $db->selectCollection('sections');

        try {
            // Remove teacher from all sections
            $sectionsColl->updateMany(
                ['teachers' => $teacher_id],
                ['$pull' => ['teachers' => $teacher_id]]
            );

            // Delete teacher
            $result = $usersColl->deleteOne(['_id' => new MongoDB\BSON\ObjectId($teacher_id)]);
            
            if ($result->getDeletedCount() > 0) {
                $_SESSION['message'] = '✓ Teacher deleted successfully';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Teacher not found';
                $_SESSION['message_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['message'] = 'Error: ' . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    }
}

header('Location: manage_teachers.php');
exit;
?>