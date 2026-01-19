<?php
require_once 'config.php';
require_once 'email_config.php';

$message = '';
$error = '';
$step = isset($_GET['step']) ? $_GET['step'] : 1;
$user_type = isset($_GET['type']) ? $_GET['type'] : 'student';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($step == 1) {
        // Step 1: Send security code to email
        $email = sanitize($_POST['email']);
        $user_type = sanitize($_POST['user_type']);
        
        $conn = getDBConnection();
        $table = ($user_type == 'admin') ? 'admins' : 'students';
        $stmt = $conn->prepare("SELECT id, email FROM $table WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Generate security code
            $code = generateSecurityCode();
            $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Store in database
            $reset_stmt = $conn->prepare("INSERT INTO password_resets (email, code, user_type, expires_at) VALUES (?, ?, ?, ?)");
            $reset_stmt->bind_param("ssss", $email, $code, $user_type, $expires_at);
            $reset_stmt->execute();
            $reset_stmt->close();
            
            // Send email
            if (sendPasswordResetEmail($email, $code, $user_type)) {
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_type'] = $user_type;
                $message = 'Security code sent to your email!';
                $step = 2;
            } else {
                $error = 'Failed to send email. For testing, your code is: ' . $code;
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_type'] = $user_type;
                $step = 2;
            }
        } else {
            $error = 'Email not found in our system';
        }
        
        $stmt->close();
        $conn->close();
    } elseif ($step == 2) {
        // Step 2: Verify security code
        $code = sanitize($_POST['code']);
        $email = $_SESSION['reset_email'];
        $user_type = $_SESSION['reset_type'];
        
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND code = ? AND user_type = ? AND expires_at > NOW() AND used = FALSE ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("sss", $email, $code, $user_type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['reset_verified'] = true;
            $step = 3;
        } else {
            $error = 'Invalid or expired security code';
        }
        
        $stmt->close();
        $conn->close();
    } elseif ($step == 3) {
        // Step 3: Reset password
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = 'Passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters';
        } elseif (!isset($_SESSION['reset_verified'])) {
            $error = 'Invalid session. Please start over.';
            $step = 1;
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $email = $_SESSION['reset_email'];
            $user_type = $_SESSION['reset_type'];
            
            $conn = getDBConnection();
            $table = ($user_type == 'admin') ? 'admins' : 'students';
            $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashed_password, $email);
            
            if ($stmt->execute()) {
                // Mark code as used
                $conn->query("UPDATE password_resets SET used = TRUE WHERE email = '$email' AND user_type = '$user_type'");
                
                $message = 'Password reset successful! You can now login.';
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_type']);
                unset($_SESSION['reset_verified']);
                $step = 4;
            } else {
                $error = 'Failed to reset password. Please try again.';
            }
            
            $stmt->close();
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Dance Academy</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-box-header">
                <div class="login-box-icon">
                    <i class="fas fa-key"></i>
                </div>
                <h2>Reset Password</h2>
                <p class="login-box-subtitle">Secure your account</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
                <!-- Step 1: Enter Email -->
                <form method="POST" action="?step=1">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-user-shield"></i>
                            Account Type
                        </label>
                        <select name="user_type" required class="form-control">
                            <option value="student" <?php echo $user_type == 'student' ? 'selected' : ''; ?>>
                                <i class="fas fa-user-graduate"></i> Student
                            </option>
                            <option value="admin" <?php echo $user_type == 'admin' ? 'selected' : ''; ?>>
                                <i class="fas fa-user-tie"></i> Admin
                            </option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-envelope"></i>
                            Email Address
                        </label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" name="email" required class="form-control" placeholder="your@email.com">
                        </div>
                        <small style="color: #64748b; display: block; margin-top: 8px;">
                            <i class="fas fa-info-circle"></i>
                            We'll send a 6-digit security code to this email
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-paper-plane"></i>
                        Send Security Code
                    </button>
                </form>
                
            <?php elseif ($step == 2): ?>
                <!-- Step 2: Enter Security Code -->
                <div class="alert alert-info" style="margin-bottom: 24px;">
                    <i class="fas fa-envelope"></i>
                    Code sent to: <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong>
                </div>
                
                <form method="POST" action="?step=2">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-shield-alt"></i>
                            Enter 6-Digit Security Code
                        </label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="text" name="code" required class="form-control" 
                                   placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                                   style="font-size: 1.5rem; text-align: center; letter-spacing: 8px;">
                        </div>
                        <small style="color: #64748b; display: block; margin-top: 8px;">
                            <i class="fas fa-clock"></i>
                            Code expires in 15 minutes
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-check"></i>
                        Verify Code
                    </button>
                </form>
                
                <div style="text-align: center; margin-top: 16px;">
                    <a href="?step=1&type=<?php echo $user_type; ?>" style="color: #2563eb; text-decoration: none;">
                        <i class="fas fa-redo"></i>
                        Resend Code
                    </a>
                </div>
                
            <?php elseif ($step == 3): ?>
                <!-- Step 3: Set New Password -->
                <div class="alert alert-success" style="margin-bottom: 24px;">
                    <i class="fas fa-check-circle"></i>
                    Code verified! Now set your new password
                </div>
                
                <form method="POST" action="?step=3">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-lock"></i>
                            New Password
                        </label>
                        <div class="input-group">
                            <i class="fas fa-key input-icon"></i>
                            <input type="password" name="new_password" required class="form-control" minlength="6">
                        </div>
                        <small style="color: #64748b; display: block; margin-top: 8px;">
                            <i class="fas fa-info-circle"></i>
                            Minimum 6 characters
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-check-double"></i>
                            Confirm New Password
                        </label>
                        <div class="input-group">
                            <i class="fas fa-key input-icon"></i>
                            <input type="password" name="confirm_password" required class="form-control" minlength="6">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-block">
                        <i class="fas fa-save"></i>
                        Reset Password
                    </button>
                </form>
                
            <?php elseif ($step == 4): ?>
                <!-- Step 4: Success -->
                <div style="text-align: center; padding: 32px 0;">
                    <div style="font-size: 5rem; color: #10b981; margin-bottom: 16px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 style="color: #10b981; margin-bottom: 16px; font-size: 1.5rem;">Password Reset Complete!</h3>
                    <p style="color: #64748b; margin-bottom: 32px;">Your password has been successfully reset.</p>
                    
                    <?php if (isset($_SESSION['reset_type']) && $_SESSION['reset_type'] == 'admin'): ?>
                        <a href="admin/login.php" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i>
                            Go to Admin Login
                        </a>
                    <?php else: ?>
                        <a href="student/login.php" class="btn btn-success">
                            <i class="fas fa-sign-in-alt"></i>
                            Go to Student Login
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <div class="login-footer">
                <?php if ($step != 4): ?>
                    <a href="index.php">
                        <i class="fas fa-arrow-left"></i>
                        Back to Home
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>