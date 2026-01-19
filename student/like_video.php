<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isStudentLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$video_id = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';
$student_id = $_SESSION['student_id'];

$conn = getDBConnection();

if ($action == 'like') {
    $stmt = $conn->prepare("INSERT IGNORE INTO likes (video_id, student_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $video_id, $student_id);
    $stmt->execute();
    $stmt->close();
} elseif ($action == 'unlike') {
    $stmt = $conn->prepare("DELETE FROM likes WHERE video_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $video_id, $student_id);
    $stmt->execute();
    $stmt->close();
}

// Get updated like status and count
$result = $conn->query("SELECT COUNT(*) as total, 
    SUM(CASE WHEN student_id = $student_id THEN 1 ELSE 0 END) as user_liked 
    FROM likes WHERE video_id = $video_id");
$data = $result->fetch_assoc();

$conn->close();

echo json_encode([
    'success' => true,
    'liked' => $data['user_liked'] > 0,
    'total_likes' => $data['total']
]);
?>