<?php
require_once '../config.php';

if (!isStudentLoggedIn()) {
    redirect('login.php');
}

$conn = getDBConnection();
$student_id = $_SESSION['student_id'];

// Get videos with like status
$videos = $conn->query("SELECT v.*, 
    COUNT(DISTINCT l.id) as total_likes,
    COUNT(DISTINCT c.id) as total_comments,
    CASE WHEN ul.id IS NOT NULL THEN 1 ELSE 0 END as user_liked
    FROM videos v
    LEFT JOIN likes l ON v.id = l.video_id
    LEFT JOIN comments c ON v.id = c.video_id
    LEFT JOIN likes ul ON v.id = ul.video_id AND ul.student_id = $student_id
    WHERE v.status = 'active'
    GROUP BY v.id
    ORDER BY v.upload_date DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="student-dashboard">
        <div class="welcome-section">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['student_name']); ?>! 👋</h1>
            <p>Continue your learning journey</p>
        </div>
        
        <div class="videos-grid">
            <?php while ($video = $videos->fetch_assoc()): ?>
            <div class="video-card">
                <div class="video-thumbnail">
                    <?php if ($video['thumbnail_path']): ?>
                        <img src="../uploads/thumbnails/<?php echo $video['thumbnail_path']; ?>" alt="Thumbnail">
                    <?php else: ?>
                        <div class="default-thumbnail">📹</div>
                    <?php endif; ?>
                    <div class="video-duration">
                        <?php echo $video['duration'] ? gmdate("i:s", $video['duration']) : "00:00"; ?>
                    </div>
                </div>
                
                <div class="video-info">
                    <h3><?php echo htmlspecialchars($video['title']); ?></h3>
                    <p class="video-description"><?php echo htmlspecialchars(substr($video['description'], 0, 100)); ?></p>
                    
                    <div class="video-meta">
                        <span class="category"><?php echo htmlspecialchars($video['category']); ?></span>
                        <span class="views">👁️ <?php echo $video['views']; ?> views</span>
                    </div>
                    
                    <div class="video-stats">
                        <span class="likes">👍 <?php echo $video['total_likes']; ?></span>
                        <span class="comments">💬 <?php echo $video['total_comments']; ?></span>
                    </div>
                    
                    <div class="video-actions">
                        <a href="watch.php?id=<?php echo $video['id']; ?>" class="btn btn-primary btn-sm">Watch Now</a>
                        <button class="btn btn-outline btn-sm like-btn" data-video-id="<?php echo $video['id']; ?>" data-liked="<?php echo $video['user_liked']; ?>">
                            <?php echo $video['user_liked'] ? '❤️ Liked' : '🤍 Like'; ?>
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    
    <script>
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const videoId = this.dataset.videoId;
            const isLiked = this.dataset.liked == '1';
            
            fetch('like_video.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'video_id=' + videoId + '&action=' + (isLiked ? 'unlike' : 'like')
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.dataset.liked = data.liked ? '1' : '0';
                    this.innerHTML = data.liked ? '❤️ Liked' : '🤍 Like';
                }
            });
        });
    });
    </script>
</body>
</html>