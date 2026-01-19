<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'video_platform');

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Session configuration
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Site configuration
define('SITE_URL', 'http://localhost/video_platform');
define('UPLOAD_PATH', __DIR__ . '/uploads/videos/');
define('THUMBNAIL_PATH', __DIR__ . '/uploads/thumbnails/');

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}
if (!file_exists(THUMBNAIL_PATH)) {
    mkdir(THUMBNAIL_PATH, 0777, true);
}

// Helper functions
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function isStudentLoggedIn() {
    return isset($_SESSION['student_id']);
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>