<?php
require_once '../config.php';

if (!isStudentLoggedIn()) {
    exit;
}

$video_id = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;
$duration = isset($_POST['duration']) ? intval($_POST['duration']) : 0;
$student_id = $_SESSION['student_id'];

if ($video_id && $duration > 0) {
    $conn = getDBConnection();
    
    // Update or insert watch history
    $stmt = $conn->prepare("INSERT INTO watch_history (video_id, student_id, watch_duration) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE watch_duration = ?");
    $stmt->bind_param("iiii", $video_id, $student_id, $duration, $duration);
    $stmt->execute();
    $stmt->close();
    
    // Update today's attendance
    $date = date('Y-m-d');
    $conn->query("UPDATE attendance 
        SET videos_watched = (SELECT COUNT(DISTINCT video_id) FROM watch_history WHERE student_id = $student_id AND DATE(last_watched) = '$date'),
            total_time = (SELECT SUM(watch_duration) FROM watch_history WHERE student_id = $student_id AND DATE(last_watched) = '$date')
        WHERE student_id = $student_id AND date = '$date'");
    
    $conn->close();
}
?>