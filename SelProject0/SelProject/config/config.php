<?php
/**
 * Application Configuration
 */
session_start();

// Base URL - adjust according to your setup
define('BASE_URL', 'http://localhost/ct-management/');

// Timezone
date_default_timezone_set('Asia/Dhaka');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session timeout (30 minutes)
// ini_set('session.gc_maxlifetime', 1800);
?>

