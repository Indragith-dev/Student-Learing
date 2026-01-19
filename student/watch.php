<?php
require_once '../config.php';

if (!isStudentLoggedIn()) {
    redirect('login.php');
}

$video_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$student_id = $_SESSION['student_id'];

$conn = getDBConnection();

// Update view count
$conn->query("UPDATE videos SET views = views + 1 WHERE id = $video_id");

// Get video details
$video_result = $conn->query("SELECT v.*, 
    COUNT(DISTINCT l.id) as total_likes,
    CASE WHEN ul.id IS NOT NULL THEN 1 ELSE 0 END as user_liked
    FROM videos v
    LEFT JOIN likes l ON v.id = l.video_id
    LEFT JOIN likes ul ON v.id = ul.video_id AND ul.student_id = $student_id
    WHERE v.id = $video_id
    GROUP BY v.id");

if ($video_result->num_rows == 0) {
    die('Video not found');
}

$video = $video_result->fetch_assoc();

// Get comments
$comments = $conn->query("SELECT c.*, s.name, s.student_id 
    FROM comments c 
    JOIN students s ON c.student_id = s.id 
    WHERE c.video_id = $video_id 
    ORDER BY c.created_at DESC");

// Handle new comment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment'])) {
    $comment = sanitize($_POST['comment']);
    $stmt = $conn->prepare("INSERT INTO comments (video_id, student_id, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $video_id, $student_id, $comment);
    $stmt->execute();
    $stmt->close();
    redirect("watch.php?id=$video_id");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($video['title']); ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="watch-container">
        <div class="video-player-section">
            <video controls class="video-player" id="videoPlayer" controlsList="nodownload" oncontextmenu="return false;">
                <source src="stream_video.php?id=<?php echo $video_id; ?>" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            
            <div class="video-details">
                <h1><?php echo htmlspecialchars($video['title']); ?></h1>
                <div class="video-meta-row">
                    <span class="category-badge"><?php echo htmlspecialchars($video['category']); ?></span>
                    <span class="views">👁️ <?php echo $video['views']; ?> views</span>
                    <span class="date">📅 <?php echo date('M d, Y', strtotime($video['upload_date'])); ?></span>
                </div>
                
                <div class="video-actions-row">
                    <button class="action-btn like-btn" data-video-id="<?php echo $video['id']; ?>" data-liked="<?php echo $video['user_liked']; ?>">
                        <?php echo $video['user_liked'] ? '❤️' : '🤍'; ?> 
                        <span class="like-count"><?php echo $video['total_likes']; ?></span>
                    </button>
                </div>
                
                <div class="video-description">
                    <h3>Description</h3>
                    <p><?php echo nl2br(htmlspecialchars($video['description'])); ?></p>
                </div>
            </div>
        </div>
        
        <div class="comments-section">
            <h2>Comments (<?php echo $comments->num_rows; ?>)</h2>
            
            <form method="POST" class="comment-form">
                <textarea name="comment" placeholder="Add a comment..." required class="form-control"></textarea>
                <button type="submit" class="btn btn-primary">Post Comment</button>
            </form>
            
            <div class="comments-list">
                <?php while ($comment = $comments->fetch_assoc()): ?>
                <div class="comment">
                    <div class="comment-header">
                        <strong><?php echo htmlspecialchars($comment['name']); ?></strong>
                        <span class="comment-time"><?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?></span>
                    </div>
                    <p><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <script>
    const videoPlayer = document.getElementById('videoPlayer');
    const videoId = <?php echo $video_id; ?>;
    const studentId = <?php echo $student_id; ?>;
    
    // Prevent right-click on video
    videoPlayer.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });
    
    // Disable keyboard shortcuts for download
    document.addEventListener('keydown', function(e) {
        // Prevent Ctrl+S (Save)
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            return false;
        }
    });
    
    // Track watch time
    setInterval(() => {
        if (!videoPlayer.paused) {
            fetch('track_watch.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `video_id=${videoId}&duration=${Math.floor(videoPlayer.currentTime)}`
            });
        }
    }, 30000); // Update every 30 seconds
    
    // Like button
    document.querySelector('.like-btn').addEventListener('click', function() {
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
                this.innerHTML = (data.liked ? '❤️' : '🤍') + ' <span class="like-count">' + data.total_likes + '</span>';
            }
        });
    });
    </script>
</body>
</html>