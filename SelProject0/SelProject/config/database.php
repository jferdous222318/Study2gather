<?php
/**
 * MongoDB Database Connection
 */
// Try to load Composer autoloader
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    // If Composer autoloader doesn't exist, try to load MongoDB classes directly
    // This is a fallback - you should run 'composer install' for proper setup
    die("Please run 'composer install' to install dependencies.");
}

use MongoDB\Client;

class Database {
    private static $instance = null;
    private $client;
    private $db;

    private function __construct() {
        try {
            // MongoDB connection string - adjust as needed
            // For local MongoDB:
            // $connectionString = "mongodb://localhost:27017";
            
            // For MongoDB Atlas (cloud):
            // Replace with your Atlas connection string
            $connectionString = "mongodb+srv://study2gether_user:2323242518@studytogether.ai6p27n.mongodb.net/";
            
            $this->client = new Client($connectionString);
            $this->db = $this->client->selectDatabase('ct_management_system');
        } catch (Exception $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getDb() {
        return $this->db;
    }

    public function getCollection($name) {
        return $this->db->selectCollection($name);
    }
}
?>

