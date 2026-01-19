<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$conn = getDBConnection();

// Get student info
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

if (!$student) {
    die('Student not found');
}

// Get statistics
$stats = $conn->query("SELECT 
    COUNT(DISTINCT wh.video_id) as videos_watched,
    SUM(wh.watch_duration) as total_watch_time,
    COUNT(DISTINCT l.video_id) as videos_liked,
    COUNT(DISTINCT c.video_id) as videos_commented,
    COUNT(DISTINCT a.date) as attendance_days
    FROM students s
    LEFT JOIN watch_history wh ON s.id = wh.student_id
    LEFT JOIN likes l ON s.id = l.student_id
    LEFT JOIN comments c ON s.id = c.student_id
    LEFT JOIN attendance a ON s.id = a.student_id
    WHERE s.id = $student_id")->fetch_assoc();

// Get recent activity
$recent_videos = $conn->query("SELECT v.title, wh.watch_duration, wh.last_watched
    FROM watch_history wh
    JOIN videos v ON wh.video_id = v.id
    WHERE wh.student_id = $student_id
    ORDER BY wh.last_watched DESC
    LIMIT 10");

// Get recent comments
$recent_comments = $conn->query("SELECT v.title, c.comment, c.created_at
    FROM comments c
    JOIN videos v ON c.video_id = v.id
    WHERE c.student_id = $student_id
    ORDER BY c.created_at DESC
    LIMIT 5");

$conn->close();

$total_hours = round($stats['total_watch_time'] / 3600, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
            <h1>👨‍🎓 Student Details</h1>
            <a href="manage_students.php" class="btn btn-outline">← Back to Students</a>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 32px; margin-bottom: 32px;">
            <div class="progress-card">
                <h2 style="margin-bottom: 24px;">Student Information</h2>
                <div style="color: #374151;">
                    <p style="margin-bottom: 12px;"><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_id']); ?></p>
                    <p style="margin-bottom: 12px;"><strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?></p>
                    <p style="margin-bottom: 12px;"><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                    <p style="margin-bottom: 12px;"><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?></p>
                    <p style="margin-bottom: 12px;"><strong>Status:</strong> <span class="status-badge <?php echo $student['status']; ?>"><?php echo ucfirst($student['status']); ?></span></p>
                    <p style="margin-bottom: 12px;"><strong>Registered:</strong> <?php echo date('M d, Y', strtotime($student['created_at'])); ?></p>
                </div>
            </div>
            
            <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
                <div class="stat-card">
                    <div class="stat-icon">📹</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['videos_watched']; ?></h3>
                        <p>Videos Watched</p>
                    </div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <div class="stat-icon">⏱️</div>
                    <div class="stat-info">
                        <h3><?php echo $total_hours; ?>h</h3>
                        <p>Total Watch Time</p>
                    </div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <div class="stat-icon">💬</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['videos_commented']; ?></h3>
                        <p>Comments Posted</p>
                    </div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info">
                        <h3><?php echo $stats['attendance_days']; ?></h3>
                        <p>Days Active</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
            <div class="dashboard-section">
                <h2>Recent Watch History</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Video</th>
                                <th>Duration</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_videos->num_rows > 0): ?>
                                <?php while ($video = $recent_videos->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($video['title']); ?></td>
                                    <td><?php echo gmdate("i:s", $video['watch_duration']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($video['last_watched'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center">No watch history</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="dashboard-section">
                <h2>Recent Comments</h2>
                <div class="comments-list" style="max-height: 400px;">
                    <?php if ($recent_comments->num_rows > 0): ?>
                        <?php while ($comment = $recent_comments->fetch_assoc()): ?>
                        <div class="comment">
                            <div class="comment-header">
                                <strong><?php echo htmlspecialchars($comment['title']); ?></strong>
                                <span class="comment-time"><?php echo date('M d, Y', strtotime($comment['created_at'])); ?></span>
                            </div>
                            <p><?php echo htmlspecialchars($comment['comment']); ?></p>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-center" style="color: #6b7280; padding: 20px;">No comments yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>