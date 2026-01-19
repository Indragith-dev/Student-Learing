<?php
require_once '../config.php';

if (!isStudentLoggedIn()) {
    redirect('login.php');
}

$student_id = $_SESSION['student_id'];
$success = '';
$error = '';

$conn = getDBConnection();

// Get student info
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        
        $stmt = $conn->prepare("UPDATE students SET name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $email, $phone, $student_id);
        
        if ($stmt->execute()) {
            $_SESSION['student_name'] = $name;
            $_SESSION['student_email'] = $email;
            $success = 'Profile updated successfully!';
            $student['name'] = $name;
            $student['email'] = $email;
            $student['phone'] = $phone;
        } else {
            $error = 'Failed to update profile';
        }
        $stmt->close();
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (password_verify($current_password, $student['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $conn->query("UPDATE students SET password = '$hashed' WHERE id = $student_id");
                    $success = 'Password changed successfully!';
                } else {
                    $error = 'Password must be at least 6 characters';
                }
            } else {
                $error = 'New passwords do not match';
            }
        } else {
            $error = 'Current password is incorrect';
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="student-dashboard">
        <h1>👤 My Profile</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
            <!-- Profile Information -->
            <div class="progress-card">
                <h2 style="margin-bottom: 24px; color: #1f2937;">Profile Information</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Student ID</label>
                        <input type="text" value="<?php echo htmlspecialchars($student['student_id']); ?>" class="form-control" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Member Since</label>
                        <input type="text" value="<?php echo date('F d, Y', strtotime($student['created_at'])); ?>" class="form-control" disabled>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="progress-card">
                <h2 style="margin-bottom: 24px; color: #1f2937;">Change Password</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required class="form-control" minlength="6">
                        <small style="color: #6b7280;">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required class="form-control" minlength="6">
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-success">Change Password</button>
                </form>
                
                <div style="margin-top: 32px; padding: 20px; background: #f9fafb; border-radius: 10px; border: 1px solid #e5e7eb;">
                    <h3 style="margin-bottom: 12px; color: #1f2937; font-size: 1.125rem;">Account Status</h3>
                    <p style="color: #6b7280; margin-bottom: 8px;">Status: <span class="status-badge <?php echo $student['status']; ?>"><?php echo ucfirst($student['status']); ?></span></p>
                    <p style="color: #6b7280;">Your account is in good standing</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>