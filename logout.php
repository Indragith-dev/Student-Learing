<?php
/**
 * logout.php
 * Handles user logout and session cleanup
 */

require_once 'includes/functions.php';

secure_session_start();

// Log the logout activity
if (isset($_SESSION['user_id'])) {
    log_activity($_SESSION['user_id'], 'Logout', 'User logged out');
}

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to home page
redirect('index.php');