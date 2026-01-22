<?php
/**
 * Delete Section
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

Auth::requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section_id = $_POST['section_id'] ?? '';

    if ($section_id) {
        $db = Database::getInstance()->getDb();
        $sectionsColl = $db->selectCollection('sections');

        try {
            $result = $sectionsColl->deleteOne(['_id' => new MongoDB\BSON\ObjectId($section_id)]);
            
            if ($result->getDeletedCount() > 0) {
                $_SESSION['message'] = 'Section deleted successfully';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Section not found';
                $_SESSION['message_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['message'] = 'Error: ' . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    }
}

header('Location: add_section.php');
exit;
?>