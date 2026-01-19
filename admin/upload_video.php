<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    
    $video_name = '';
    $thumbnail_name = '';
    
    // Handle video upload
    if (isset($_FILES['video']) && $_FILES['video']['error'] == 0) {
        $allowed = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm'];
        $video_ext = strtolower(pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION));
        
        if (in_array($video_ext, $allowed)) {
            $video_name = uniqid() . '.' . $video_ext;
            move_uploaded_file($_FILES['video']['tmp_name'], UPLOAD_PATH . $video_name);
        } else {
            $error = 'Invalid video format';
        }
    }
    
    // Handle thumbnail upload
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $thumb_ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        
        if (in_array($thumb_ext, $allowed)) {
            $thumbnail_name = uniqid() . '.' . $thumb_ext;
            move_uploaded_file($_FILES['thumbnail']['tmp_name'], THUMBNAIL_PATH . $thumbnail_name);
        }
    }
    
    if ($video_name && !$error) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("INSERT INTO videos (title, description, video_path, thumbnail_path, category, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $title, $description, $video_name, $thumbnail_name, $category, $_SESSION['admin_id']);
        
        if ($stmt->execute()) {
            $success = 'Video uploaded successfully!';
        } else {
            $error = 'Failed to upload video';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Video</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <h1>Upload New Video</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <div class="form-group">
                    <label>Video Title *</label>
                    <input type="text" name="title" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4" class="form-control"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required class="form-control">
                        <option value="">Select Category</option>
                        <option value="Mathematics">Mathematics</option>
                        <option value="Science">Science</option>
                        <option value="Programming">Programming</option>
                        <option value="Language">Language</option>
                        <option value="History">History</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Video File * (MP4, AVI, MOV, WebM)</label>
                    <input type="file" name="video" accept="video/*" required class="form-control">
                    <small>Maximum file size: Check your php.ini settings</small>
                </div>
                
                <div class="form-group">
                    <label>Thumbnail (Optional)</label>
                    <input type="file" name="thumbnail" accept="image/*" class="form-control">
                </div>
                
                <button type="submit" class="btn btn-primary">Upload Video</button>
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>