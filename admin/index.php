<?php
/**
 * admin/index.php
 * Admin Login Page
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

secure_session_start();

// If already logged in as admin, redirect to dashboard
if (is_logged_in() && $_SESSION['role'] === 'admin') {
    redirect('dashboard.php');
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    
    // Get user from database
    $user = get_user_by_username($username);
    
    if ($user && verify_password($password, $user['password'])) {
        // Check if user is admin
        if ($user['role'] === 'admin') {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = 'admin';
            $_SESSION['username'] = $user['username'];
            
            // Log activity
            log_activity($user['user_id'], 'Login', 'Admin logged in');
            
            // Redirect to admin dashboard
            redirect('dashboard.php');
        } else {
            $error = 'Access denied. Admin credentials required.';
        }
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Dance Academy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-blue) 100%);
            padding: 2rem;
        }
        
        .login-box {
            max-width: 450px;
            width: 100%;
            background: var(--white);
            padding: 3rem;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header .icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1rem;
            color: var(--white);
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
        }
        
        .alert-danger {
            background: var(--danger);
            color: var(--white);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="icon">👨‍💼</div>
                <h1>Admin Portal</h1>
                <p style="color: var(--gray);">Dance Academy Management System</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input 
                        type="text" 
                        name="username" 
                        class="form-control" 
                        required 
                        autofocus
                        placeholder="Enter your username"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        class="form-control" 
                        required
                        placeholder="Enter your password"
                    >
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                    🔐 Login to Admin Portal
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="forgot_password.php" style="color: var(--primary-blue);">
                    Forgot your password?
                </a>
            </div>
            
            <hr style="margin: 2rem 0; border: none; border-top: 1px solid var(--light-gray);">
            
            <div style="text-align: center;">
                <p style="color: var(--gray); margin-bottom: 1rem;">Other Portals</p>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <a href="../student/index.php" class="btn btn-sm btn-secondary">
                        🎓 Student
                    </a>
                    <a href="../instructor/index.php" class="btn btn-sm btn-secondary">
                        👨‍🏫 Instructor
                    </a>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="../index.php" style="color: var(--gray);">
                    ← Back to Home
                </a>
            </div>
        </div>
    </div>

    <script>
        // Add enter key support
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('input');
            
            inputs.forEach((input, index) => {
                input.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        if (index < inputs.length - 1) {
                            inputs[index + 1].focus();
                        } else {
                            form.submit();
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>