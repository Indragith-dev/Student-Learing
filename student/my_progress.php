<?php
require_once '../config.php';

if (!isStudentLoggedIn()) {
    redirect('login.php');
}

$student_id = $_SESSION['student_id'];
$conn = getDBConnection();

// Get student stats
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

// Get recent watch history
$recent_videos = $conn->query("SELECT v.*, wh.watch_duration, wh.last_watched
    FROM watch_history wh
    JOIN videos v ON wh.video_id = v.id
    WHERE wh.student_id = $student_id
    ORDER BY wh.last_watched DESC
    LIMIT 10");

// Get attendance history
$attendance_history = $conn->query("SELECT * FROM attendance 
    WHERE student_id = $student_id 
    ORDER BY date DESC 
    LIMIT 30");

// Total videos available
$total_videos = $conn->query("SELECT COUNT(*) as count FROM videos WHERE status = 'active'")->fetch_assoc()['count'];

$conn->close();

$watch_percentage = $total_videos > 0 ? round(($stats['videos_watched'] / $total_videos) * 100) : 0;
$total_hours = round($stats['total_watch_time'] / 3600, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="student-dashboard">
        <h1>📊 My Progress</h1>
        
        <div class="stats-grid">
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
                <div class="stat-icon">❤️</div>
                <div class="stat-info">
                    <h3><?php echo $stats['videos_liked']; ?></h3>
                    <p>Videos Liked</p>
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
        
        <div class="progress-grid">
            <div class="progress-card">
                <h3>Course Completion</h3>
                <p style="color: #6b7280; font-size: 0.95rem; margin-bottom: 12px;">
                    You've watched <?php echo $stats['videos_watched']; ?> out of <?php echo $total_videos; ?> videos
                </p>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $watch_percentage; ?>%"></div>
                </div>
                <p style="margin-top: 8px; font-weight: 600; color: #4f46e5;"><?php echo $watch_percentage; ?>% Complete</p>
            </div>
            
            <div class="progress-card">
                <h3>Engagement Score</h3>
                <p style="color: #6b7280; font-size: 0.95rem; margin-bottom: 12px;">
                    Based on likes, comments, and participation
                </p>
                <?php 
                $engagement_score = min(100, ($stats['videos_liked'] * 5) + ($stats['videos_commented'] * 10));
                ?>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $engagement_score; ?>%; background: linear-gradient(90deg, #10b981, #059669);"></div>
                </div>
                <p style="margin-top: 8px; font-weight: 600; color: #10b981;"><?php echo $engagement_score; ?> Points</p>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Recent Watch History</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Video Title</th>
                            <th>Category</th>
                            <th>Watch Duration</th>
                            <th>Last Watched</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_videos->num_rows > 0): ?>
                            <?php while ($video = $recent_videos->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($video['title']); ?></td>
                                <td><span class="category"><?php echo htmlspecialchars($video['category']); ?></span></td>
                                <td><?php echo gmdate("i:s", $video['watch_duration']); ?> mins</td>
                                <td><?php echo date('M d, Y H:i', strtotime($video['last_watched'])); ?></td>
                                <td>
                                    <a href="watch.php?id=<?php echo $video['id']; ?>" class="btn btn-primary btn-sm">Continue Watching</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No watch history yet. Start watching videos!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Attendance History</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Login Time</th>
                            <th>Logout Time</th>
                            <th>Time Spent</th>
                            <th>Videos Watched</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($attendance_history->num_rows > 0): ?>
                            <?php while ($att = $attendance_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($att['date'])); ?></td>
                                <td><?php echo date('H:i', strtotime($att['login_time'])); ?></td>
                                <td><?php echo $att['logout_time'] ? date('H:i', strtotime($att['logout_time'])) : 'Active'; ?></td>
                                <td><?php echo round($att['total_time'] / 60, 2); ?> mins</td>
                                <td><?php echo $att['videos_watched']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No attendance records yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>