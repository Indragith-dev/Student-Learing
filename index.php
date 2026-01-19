<?php
require_once 'config.php';

// Redirect based on login status
if (isAdminLoggedIn()) {
    redirect('admin/dashboard.php');
} elseif (isStudentLoggedIn()) {
    redirect('student/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dance Academy - Video Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>
                <i class="fas fa-house-laptop"></i>
                Dance Academy
            </h1>
            <p>Access quality dance tutorials anytime, anywhere</p>
        </header>
        
        <div class="login-options">
            <div class="login-card">
                <div class="login-card-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h2>Admin Portal</h2>
                <p>Manage videos, students, categories and platform content</p>
                <a href="admin/login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Admin Login
                </a>
            </div>
            
            <div class="login-card">
                <div class="login-card-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h2>Student Access</h2>
                <p>Watch dance tutorials, participate, and track your progress</p>
                <a href="student/login.php" class="btn btn-success">
                    <i class="fas fa-sign-in-alt"></i>
                    Student Login
                </a>
                <a href="student/register.php" class="btn btn-outline">
                    <i class="fas fa-user-plus"></i>
                    Register Now
                </a>
            </div>
        </div>
        
        <div class="features">
            <h3>
                <i class="fas fa-star"></i>
                Platform Features
            </h3>
            <div class="feature-grid">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-video"></i>
                    </div>
                    <h4>Dance Video Library</h4>
                    <p>Access extensive collection of dance tutorials across multiple styles</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h4>Interactive Comments</h4>
                    <p>Engage with content through comments and discussions with instructors</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Progress Tracking</h4>
                    <p>Monitor your learning journey, watch history, and attendance records</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h4>Like & Save</h4>
                    <p>Bookmark your favorite dance tutorials for quick access</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-folder-tree"></i>
                    </div>
                    <h4>Organized Categories</h4>
                    <p>Browse videos by dance style, difficulty level, and more</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h4>Secure & Protected</h4>
                    <p>Your progress and data are safe with enterprise-level security</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>