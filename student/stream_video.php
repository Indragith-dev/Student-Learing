<?php
require_once '../config.php';

// Only allow logged-in students
if (!isStudentLoggedIn()) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access denied');
}

// Get video ID
$video_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$video_id) {
    header('HTTP/1.0 404 Not Found');
    exit('Video not found');
}

// Get video info from database
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT video_path, title FROM videos WHERE id = ? AND status = 'active'");
$stmt->bind_param("i", $video_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('HTTP/1.0 404 Not Found');
    exit('Video not found');
}

$video = $result->fetch_assoc();
$video_path = UPLOAD_PATH . $video['video_path'];

$stmt->close();
$conn->close();

// Check if file exists
if (!file_exists($video_path)) {
    header('HTTP/1.0 404 Not Found');
    exit('Video file not found');
}

// Get file info
$filesize = filesize($video_path);
$file_extension = strtolower(pathinfo($video_path, PATHINFO_EXTENSION));

// Set content type based on extension
$content_types = [
    'mp4' => 'video/mp4',
    'webm' => 'video/webm',
    'ogg' => 'video/ogg',
    'avi' => 'video/x-msvideo',
    'mov' => 'video/quicktime',
    'flv' => 'video/x-flv',
    'wmv' => 'video/x-ms-wmv'
];

$content_type = isset($content_types[$file_extension]) ? $content_types[$file_extension] : 'application/octet-stream';

// Prevent caching for security
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// Set headers to prevent download
header('Content-Type: ' . $content_type);
header('Content-Disposition: inline; filename="' . basename($video_path) . '"');
header('Accept-Ranges: bytes');
header('Content-Length: ' . $filesize);

// Disable download by setting additional headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

// Handle range requests for video seeking
if (isset($_SERVER['HTTP_RANGE'])) {
    list($unit, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
    
    if ($unit == 'bytes') {
        list($start, $end) = explode('-', $range);
        $start = intval($start);
        $end = ($end === '') ? $filesize - 1 : intval($end);
        
        // Validate range
        if ($start > $end || $start < 0 || $end >= $filesize) {
            header('HTTP/1.1 416 Requested Range Not Satisfiable');
            exit();
        }
        
        $length = $end - $start + 1;
        
        header('HTTP/1.1 206 Partial Content');
        header("Content-Range: bytes $start-$end/$filesize");
        header("Content-Length: $length");
        
        // Open file and seek to start position
        $fp = fopen($video_path, 'rb');
        fseek($fp, $start);
        
        // Output the requested range
        $buffer = 8192;
        $sent = 0;
        
        while (!feof($fp) && $sent < $length) {
            $chunk_size = min($buffer, $length - $sent);
            echo fread($fp, $chunk_size);
            flush();
            $sent += $chunk_size;
        }
        
        fclose($fp);
    }
} else {
    // Normal file output
    readfile($video_path);
}

exit();
?>