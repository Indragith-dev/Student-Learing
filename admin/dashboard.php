<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$conn = getDBConnection();

// Get statistics
$total_videos = $conn->query("SELECT COUNT(*) as count FROM videos")->fetch_assoc()['count'];
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$total_views = $conn->query("SELECT SUM(views) as count FROM videos")->fetch_assoc()['count'] ?? 0;
$today_attendance = $conn->query("SELECT COUNT(DISTINCT student_id) as count FROM attendance WHERE date = CURDATE()")->fetch_assoc()['count'];

// Get recent videos
$recent_videos = $conn->query("SELECT v.*, COUNT(DISTINCT l.id) as likes, COUNT(DISTINCT c.id) as comments 
    FROM videos v 
    LEFT JOIN likes l ON v.id = l.video_id 
    LEFT JOIN comments c ON v.id = c.video_id 
    GROUP BY v.id 
    ORDER BY v.upload_date DESC 
    LIMIT 5");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <h1>Dashboard Overview</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📹</div>
                <div class="stat-info">
                    <h3><?php echo $total_videos; ?></h3>
                    <p>Total Videos</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👨‍🎓</div>
                <div class="stat-info">
                    <h3><?php echo $total_students; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👁️</div>
                <div class="stat-info">
                    <h3><?php echo $total_views; ?></h3>
                    <p>Total Views</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $today_attendance; ?></h3>
                    <p>Today's Attendance</p>
                </div>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Recent Videos</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Views</th>
                            <th>Likes</th>
                            <th>Comments</th>
                            <th>Upload Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($video = $recent_videos->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($video['title']); ?></td>
                            <td><?php echo htmlspecialchars($video['category']); ?></td>
                            <td><?php echo $video['views']; ?></td>
                            <td><?php echo $video['likes']; ?></td>
                            <td><?php echo $video['comments']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($video['upload_date'])); ?></td>
                            <td>
                                <a href="edit_video.php?id=<?php echo $video['id']; ?>" class="btn-sm">Edit</a>
                                <a href="delete_video.php?id=<?php echo $video['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Delete this video?')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <a href="upload_video.php" class="btn btn-primary">Upload New Video</a>
            <a href="manage_students.php" class="btn btn-success">Manage Students</a>
            <a href="attendance_report.php" class="btn btn-info">View Attendance</a>
        </div>
    </div>
</body>
</html>