<?php
/**
 * includes/functions.php
 * Core Utility Functions for Dance Academy Management System
 * Contains reusable helper functions used throughout the application
 */

// Prevent direct access
if (!defined('DB_NAME')) {
    require_once __DIR__ . '/../config/database.php';
}

/**
 * Start secure session
 * Implements session security best practices
 */
function secure_session_start() {
    // Prevent session fixation
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
        
        session_start();
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * Check if user is logged in
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check if user has specific role
 * @param string $role Role to check (admin, instructor, student)
 * @return bool
 */
function has_role($role) {
    return is_logged_in() && $_SESSION['role'] === $role;
}

/**
 * Redirect if not logged in
 * @param string $redirect_to URL to redirect if not logged in
 */
function require_login($redirect_to = '../index.php') {
    if (!is_logged_in()) {
        redirect($redirect_to);
    }
}

/**
 * Redirect if not specific role
 * @param string $role Required role
 * @param string $redirect_to URL to redirect
 */
function require_role($role, $redirect_to = '../index.php') {
    if (!has_role($role)) {
        redirect($redirect_to);
    }
}

/**
 * Redirect to URL
 * @param string $url Destination URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Hash password using bcrypt
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password against hash
 * @param string $password Plain text password
 * @param string $hash Stored hash
 * @return bool
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random OTP
 * @param int $length OTP length (default 6)
 * @return string
 */
function generate_otp($length = 6) {
    $otp = '';
    for ($i = 0; $i < $length; $i++) {
        $otp .= random_int(0, 9);
    }
    return $otp;
}

/**
 * Create OTP for user and send email
 * @param int $user_id User ID
 * @param string $email User email
 * @param string $username Username
 * @return bool Success status
 */
function create_and_send_otp($user_id, $email, $username) {
    require_once __DIR__ . '/../config/smtp_config.php';
    
    // Delete old OTPs for this user
    db_execute("DELETE FROM otp_tokens WHERE user_id = ?", "i", [$user_id]);
    
    // Generate new OTP
    $otp = generate_otp(6);
    $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    // Store OTP in database
    $sql = "INSERT INTO otp_tokens (user_id, otp_code, expires_at, ip_address) VALUES (?, ?, ?, ?)";
    $result = db_execute($sql, "isss", [$user_id, $otp, $expires_at, $ip_address]);
    
    if (!$result) {
        return false;
    }
    
    // Send email
    return send_otp_email($email, $otp, $username);
}

/**
 * Verify OTP
 * @param int $user_id User ID
 * @param string $otp OTP code
 * @return bool
 */
function verify_otp($user_id, $otp) {
    $sql = "SELECT * FROM otp_tokens 
            WHERE user_id = ? 
            AND otp_code = ? 
            AND expires_at > NOW() 
            AND is_used = 0 
            LIMIT 1";
    
    $result = db_fetch_one($sql, "is", [$user_id, $otp]);
    
    if ($result) {
        // Mark OTP as used
        db_execute("UPDATE otp_tokens SET is_used = 1 WHERE otp_id = ?", "i", [$result['otp_id']]);
        return true;
    }
    
    return false;
}

/**
 * Upload file with validation
 * @param array $file $_FILES array element
 * @param string $upload_dir Upload directory
 * @param array $allowed_types Allowed file extensions
 * @param int $max_size Maximum file size in bytes
 * @return array ['success' => bool, 'filename' => string, 'error' => string]
 */
function upload_file($file, $upload_dir, $allowed_types, $max_size) {
    $response = ['success' => false, 'filename' => '', 'error' => ''];
    
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        $response['error'] = 'No file uploaded';
        return $response;
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $response['error'] = 'Upload error: ' . $file['error'];
        return $response;
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        $response['error'] = 'File too large. Maximum size: ' . format_bytes($max_size);
        return $response;
    }
    
    // Get file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check allowed types
    if (!in_array($ext, $allowed_types)) {
        $response['error'] = 'Invalid file type. Allowed: ' . implode(', ', $allowed_types);
        return $response;
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $upload_dir . $filename;
    
    // Create directory if not exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $response['success'] = true;
        $response['filename'] = $filename;
    } else {
        $response['error'] = 'Failed to move uploaded file';
    }
    
    return $response;
}

/**
 * Upload video file
 * @param array $file $_FILES element
 * @return array Upload response
 */
function upload_video($file) {
    return upload_file(
        $file,
        VIDEO_UPLOAD_PATH,
        ALLOWED_VIDEO_TYPES,
        MAX_VIDEO_SIZE
    );
}

/**
 * Upload image file
 * @param array $file $_FILES element
 * @return array Upload response
 */
function upload_image($file) {
    return upload_file(
        $file,
        IMAGE_UPLOAD_PATH,
        ALLOWED_IMAGE_TYPES,
        MAX_IMAGE_SIZE
    );
}

/**
 * Format bytes to human readable size
 * @param int $bytes Bytes
 * @param int $precision Decimal places
 * @return string
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Format seconds to duration (HH:MM:SS)
 * @param int $seconds Seconds
 * @return string
 */
function format_duration($seconds) {
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    
    if ($hours > 0) {
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
    return sprintf('%02d:%02d', $minutes, $seconds);
}

/**
 * Time ago format (e.g., "2 hours ago")
 * @param string $datetime Datetime string
 * @return string
 */
function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    if ($difference < 60) {
        return 'Just now';
    } elseif ($difference < 3600) {
        $mins = floor($difference / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 86400) {
        $hours = floor($difference / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 604800) {
        $days = floor($difference / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M j, Y', $timestamp);
    }
}

/**
 * Get user by ID
 * @param int $user_id User ID
 * @return array|null User data
 */
function get_user_by_id($user_id) {
    $sql = "SELECT * FROM users WHERE user_id = ?";
    return db_fetch_one($sql, "i", [$user_id]);
}

/**
 * Get user by username
 * @param string $username Username
 * @return array|null User data
 */
function get_user_by_username($username) {
    $sql = "SELECT * FROM users WHERE username = ?";
    return db_fetch_one($sql, "s", [$username]);
}

/**
 * Get user by email
 * @param string $email Email
 * @return array|null User data
 */
function get_user_by_email($email) {
    $sql = "SELECT u.*, s.email FROM users u 
            LEFT JOIN students s ON u.user_id = s.user_id 
            WHERE s.email = ?
            UNION
            SELECT u.*, i.email FROM users u 
            LEFT JOIN instructors i ON u.user_id = i.user_id 
            WHERE i.email = ?";
    return db_fetch_one($sql, "ss", [$email, $email]);
}

/**
 * Get student details
 * @param int $student_id Student ID
 * @return array|null Student data
 */
function get_student($student_id) {
    $sql = "SELECT s.*, u.username, u.status as user_status, c.category_name 
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            LEFT JOIN categories c ON s.category_id = c.category_id
            WHERE s.student_id = ?";
    return db_fetch_one($sql, "i", [$student_id]);
}

/**
 * Get instructor details
 * @param int $instructor_id Instructor ID
 * @return array|null Instructor data
 */
function get_instructor($instructor_id) {
    $sql = "SELECT i.*, u.username FROM instructors i
            JOIN users u ON i.user_id = u.user_id
            WHERE i.instructor_id = ?";
    return db_fetch_one($sql, "i", [$instructor_id]);
}

/**
 * Get all categories
 * @param bool $active_only Get only active categories
 * @return array Categories
 */
function get_all_categories($active_only = true) {
    $sql = "SELECT * FROM categories";
    if ($active_only) {
        $sql .= " WHERE is_active = 1";
    }
    $sql .= " ORDER BY category_name";
    return db_fetch_all($sql);
}

/**
 * Get classes by category
 * @param int $category_id Category ID
 * @param bool $active_only Get only active classes
 * @return array Classes
 */
function get_classes_by_category($category_id, $active_only = true) {
    $sql = "SELECT c.*, i.full_name as instructor_name 
            FROM classes c
            JOIN instructors i ON c.instructor_id = i.instructor_id
            WHERE c.category_id = ?";
    if ($active_only) {
        $sql .= " AND c.is_active = 1";
    }
    $sql .= " ORDER BY c.upload_date DESC";
    return db_fetch_all($sql, "i", [$category_id]);
}

/**
 * Get student enrollments
 * @param int $student_id Student ID
 * @return array Enrollments
 */
function get_student_enrollments($student_id) {
    $sql = "SELECT e.*, c.class_name, c.dance_style, c.thumbnail, 
                   i.full_name as instructor_name
            FROM enrollments e
            JOIN classes c ON e.class_id = c.class_id
            JOIN instructors i ON c.instructor_id = i.instructor_id
            WHERE e.student_id = ?
            ORDER BY e.enrollment_date DESC";
    return db_fetch_all($sql, "i", [$student_id]);
}

/**
 * Check if student is enrolled in class
 * @param int $student_id Student ID
 * @param int $class_id Class ID
 * @return bool
 */
function is_enrolled($student_id, $class_id) {
    $sql = "SELECT enrollment_id FROM enrollments 
            WHERE student_id = ? AND class_id = ?";
    $result = db_fetch_one($sql, "ii", [$student_id, $class_id]);
    return $result !== null;
}

/**
 * Enroll student in class
 * @param int $student_id Student ID
 * @param int $class_id Class ID
 * @return bool Success
 */
function enroll_student($student_id, $class_id) {
    if (is_enrolled($student_id, $class_id)) {
        return false;
    }
    
    $sql = "INSERT INTO enrollments (student_id, class_id, enrollment_date, status) 
            VALUES (?, ?, CURDATE(), 'active')";
    return db_execute($sql, "ii", [$student_id, $class_id]) > 0;
}

/**
 * Track video watch
 * @param int $student_id Student ID
 * @param int $class_id Class ID
 * @param int $watch_duration Duration in seconds
 * @param int $last_position Last playback position
 * @param bool $completed Whether video was completed
 */
function track_video_watch($student_id, $class_id, $watch_duration, $last_position, $completed = false) {
    // Check if record exists
    $sql = "SELECT watch_id FROM watch_history 
            WHERE student_id = ? AND class_id = ?";
    $existing = db_fetch_one($sql, "ii", [$student_id, $class_id]);
    
    if ($existing) {
        // Update existing record
        $sql = "UPDATE watch_history 
                SET watch_duration = watch_duration + ?, 
                    last_position = ?, 
                    completed = ?,
                    last_updated = NOW()
                WHERE watch_id = ?";
        db_execute($sql, "iiii", [$watch_duration, $last_position, $completed ? 1 : 0, $existing['watch_id']]);
    } else {
        // Insert new record
        $sql = "INSERT INTO watch_history (student_id, class_id, watch_duration, last_position, completed) 
                VALUES (?, ?, ?, ?, ?)";
        db_execute($sql, "iiiii", [$student_id, $class_id, $watch_duration, $last_position, $completed ? 1 : 0]);
    }
}

/**
 * Get dashboard statistics
 * @param string $role User role (admin, instructor, student)
 * @param int $user_specific_id User-specific ID
 * @return array Statistics
 */
function get_dashboard_stats($role, $user_specific_id = null) {
    $stats = [];
    
    if ($role === 'admin') {
        // Total videos
        $result = db_fetch_one("SELECT COUNT(*) as count FROM classes WHERE is_active = 1");
        $stats['total_videos'] = $result['count'];
        
        // Total students
        $result = db_fetch_one("SELECT COUNT(*) as count FROM students WHERE status = 'approved'");
        $stats['total_students'] = $result['count'];
        
        // Pending approvals
        $result = db_fetch_one("SELECT COUNT(*) as count FROM students WHERE status = 'pending'");
        $stats['pending_approvals'] = $result['count'];
        
        // Total watch hours
        $result = db_fetch_one("SELECT SUM(watch_duration) as total FROM watch_history");
        $stats['total_watch_hours'] = round($result['total'] / 3600, 2);
        
        // Top students
        $stats['top_students'] = db_fetch_all("
            SELECT s.full_name, s.email, 
                   AVG(e.progress_percentage) as avg_progress,
                   COUNT(e.enrollment_id) as total_enrollments
            FROM students s
            JOIN enrollments e ON s.student_id = e.student_id
            WHERE s.status = 'approved'
            GROUP BY s.student_id
            ORDER BY avg_progress DESC
            LIMIT 5
        ");
    }
    
    return $stats;
}

/**
 * Create notification
 * @param int $user_id User ID
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (info, success, warning, error)
 * @param string $link Optional link
 * @return bool Success
 */
function create_notification($user_id, $title, $message, $type = 'info', $link = null) {
    $sql = "INSERT INTO notifications (user_id, title, message, type, link) 
            VALUES (?, ?, ?, ?, ?)";
    return db_execute($sql, "issss", [$user_id, $title, $message, $type, $link]) > 0;
}

/**
 * Generate CSRF token
 * @return string Token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool Valid
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Display success message
 * @param string $message Message text
 */
function set_flash_message($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Get and clear flash message
 * @return array|null Message data
 */
function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'text' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * Log activity
 * @param int $user_id User ID
 * @param string $action Action description
 * @param string $details Additional details
 */
function log_activity($user_id, $action, $details = '') {
    // Implementation depends on if you want activity logging
    // Can create an activity_log table
    error_log("User $user_id: $action - $details");
}