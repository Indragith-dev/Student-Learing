<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$video_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$success = '';
$error = '';

$conn = getDBConnection();
$video = $conn->query("SELECT * FROM videos WHERE id = $video_id")->fetch_assoc();

if (!$video) {
    die('Video not found');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    
    $thumbnail_name = $video['thumbnail_path'];
    
    // Handle new thumbnail upload
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $thumb_ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        
        if (in_array($thumb_ext, $allowed)) {
            // Delete old thumbnail
            if ($thumbnail_name && file_exists(THUMBNAIL_PATH . $thumbnail_name)) {
                unlink(THUMBNAIL_PATH . $thumbnail_name);
            }
            
            $thumbnail_name = uniqid() . '.' . $thumb_ext;
            move_uploaded_file($_FILES['thumbnail']['tmp_name'], THUMBNAIL_PATH . $thumbnail_name);
        }
    }
    
    $stmt = $conn->prepare("UPDATE videos SET title = ?, description = ?, category = ?, thumbnail_path = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $title, $description, $category, $thumbnail_name, $video_id);
    
    if ($stmt->execute()) {
        $success = 'Video updated successfully!';
        $video['title'] = $title;
        $video['description'] = $description;
        $video['category'] = $category;
        $video['thumbnail_path'] = $thumbnail_name;
    } else {
        $error = 'Failed to update video';
    }
    
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Video</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <h1>✏️ Edit Video</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px;">
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" class="upload-form">
                    <div class="form-group">
                        <label>Video Title *</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($video['title']); ?>" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="6" class="form-control"><?php echo htmlspecialchars($video['description']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" required class="form-control">
                            <option value="Mathematics" <?php echo $video['category'] == 'Mathematics' ? 'selected' : ''; ?>>Mathematics</option>
                            <option value="Science" <?php echo $video['category'] == 'Science' ? 'selected' : ''; ?>>Science</option>
                            <option value="Programming" <?php echo $video['category'] == 'Programming' ? 'selected' : ''; ?>>Programming</option>
                            <option value="Language" <?php echo $video['category'] == 'Language' ? 'selected' : ''; ?>>Language</option>
                            <option value="History" <?php echo $video['category'] == 'History' ? 'selected' : ''; ?>>History</option>
                            <option value="Other" <?php echo $video['category'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Change Thumbnail (Optional)</label>
                        <input type="file" name="thumbnail" accept="image/*" class="form-control">
                        <small style="color: #6b7280;">Leave empty to keep current thumbnail</small>
                    </div>
                    
                    <div style="display: flex; gap: 12px;">
                        <button type="submit" class="btn btn-primary">Update Video</button>
                        <a href="manage_videos.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
            
            <div>
                <div class="progress-card">
                    <h3 style="margin-bottom: 16px;">Current Thumbnail</h3>
                    <?php if ($video['thumbnail_path']): ?>
                        <img src="../uploads/thumbnails/<?php echo $video['thumbnail_path']; ?>" 
                             style="width: 100%; border-radius: 8px; margin-bottom: 16px;">
                    <?php else: ?>
                        <div style="width: 100%; height: 200px; background: #f3f4f6; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 4rem; margin-bottom: 16px;">📹</div>
                    <?php endif; ?>
                    
                    <h3 style="margin-bottom: 16px;">Video Stats</h3>
                    <div style="color: #6b7280; font-size: 0.95rem;">
                        <p style="margin-bottom: 8px;">👁️ Views: <strong><?php echo $video['views']; ?></strong></p>
                        <p style="margin-bottom: 8px;">📅 Uploaded: <strong><?php echo date('M d, Y', strtotime($video['upload_date'])); ?></strong></p>
                        <p style="margin-bottom: 8px;">📊 Status: <span class="status-badge <?php echo $video['status']; ?>"><?php echo ucfirst($video['status']); ?></span></p>
                    </div>
                    
                    <div style="margin-top: 24px;">
                        <a href="../student/watch.php?id=<?php echo $video['id']; ?>" class="btn btn-success btn-block" target="_blank">Preview Video</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>