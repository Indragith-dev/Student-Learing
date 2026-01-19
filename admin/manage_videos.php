<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $video = $conn->query("SELECT video_path, thumbnail_path FROM videos WHERE id = $id")->fetch_assoc();
    
    if ($video) {
        // Delete files
        if (file_exists(UPLOAD_PATH . $video['video_path'])) {
            unlink(UPLOAD_PATH . $video['video_path']);
        }
        if ($video['thumbnail_path'] && file_exists(THUMBNAIL_PATH . $video['thumbnail_path'])) {
            unlink(THUMBNAIL_PATH . $video['thumbnail_path']);
        }
        
        // Delete from database
        $conn->query("DELETE FROM videos WHERE id = $id");
    }
    
    redirect('manage_videos.php');
}

// Handle status toggle
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $conn->query("UPDATE videos SET status = IF(status = 'active', 'inactive', 'active') WHERE id = $id");
    redirect('manage_videos.php');
}

// Get all videos
$videos = $conn->query("SELECT v.*, 
    COUNT(DISTINCT l.id) as total_likes,
    COUNT(DISTINCT c.id) as total_comments,
    a.username as uploaded_by_name
    FROM videos v
    LEFT JOIN likes l ON v.id = l.video_id
    LEFT JOIN comments c ON v.id = c.video_id
    LEFT JOIN admins a ON v.uploaded_by = a.id
    GROUP BY v.id
    ORDER BY v.upload_date DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Videos</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
            <h1>📹 Manage Videos</h1>
            <a href="upload_video.php" class="btn btn-primary">+ Upload New Video</a>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Thumbnail</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Views</th>
                        <th>Likes</th>
                        <th>Comments</th>
                        <th>Status</th>
                        <th>Uploaded By</th>
                        <th>Upload Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($video = $videos->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if ($video['thumbnail_path']): ?>
                                <img src="../uploads/thumbnails/<?php echo $video['thumbnail_path']; ?>" 
                                     style="width: 80px; height: 60px; object-fit: cover; border-radius: 6px;">
                            <?php else: ?>
                                <div style="width: 80px; height: 60px; background: #f3f4f6; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">📹</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($video['title']); ?></strong>
                        </td>
                        <td>
                            <span class="category"><?php echo htmlspecialchars($video['category']); ?></span>
                        </td>
                        <td><?php echo $video['views']; ?></td>
                        <td>👍 <?php echo $video['total_likes']; ?></td>
                        <td>💬 <?php echo $video['total_comments']; ?></td>
                        <td>
                            <span class="status-badge <?php echo $video['status']; ?>">
                                <?php echo ucfirst($video['status']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($video['uploaded_by_name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($video['upload_date'])); ?></td>
                        <td>
                            <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                <a href="edit_video.php?id=<?php echo $video['id']; ?>" class="btn-sm" style="background: #3b82f6;">Edit</a>
                                <a href="?toggle=<?php echo $video['id']; ?>" class="btn-sm" style="background: #f59e0b;">
                                    <?php echo $video['status'] == 'active' ? 'Hide' : 'Show'; ?>
                                </a>
                                <a href="?delete=<?php echo $video['id']; ?>" class="btn-sm btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this video? This action cannot be undone.')">Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>