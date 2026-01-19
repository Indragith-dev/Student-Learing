<?php
/**
 * index.php
 * Main Landing Page - Entry point for the Dance Academy System
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

secure_session_start();

// If already logged in, redirect to appropriate dashboard
if (is_logged_in()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') {
        redirect('admin/dashboard.php');
    } elseif ($role === 'instructor') {
        redirect('instructor/dashboard.php');
    } elseif ($role === 'student') {
        redirect('student/dashboard.php');
    }
}

// Get featured categories
$featured_categories = db_fetch_all("
    SELECT c.*, COUNT(cl.class_id) as class_count
    FROM categories c
    LEFT JOIN classes cl ON c.category_id = cl.category_id AND cl.is_active = 1
    WHERE c.is_active = 1
    GROUP BY c.category_id
    ORDER BY class_count DESC
    LIMIT 6
");

// Get total statistics
$total_stats = db_fetch_one("
    SELECT 
        (SELECT COUNT(*) FROM classes WHERE is_active = 1) as total_videos,
        (SELECT COUNT(*) FROM students WHERE status = 'approved') as total_students,
        (SELECT COUNT(*) FROM instructors) as total_instructors
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dance Academy - Learn Dance Online with Expert Instructors</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Additional landing page styles */
        .features-section {
            padding: 4rem 0;
            background: var(--white);
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }
        
        .feature-card {
            text-align: center;
            padding: 2rem;
            background: var(--bg-secondary);
            border-radius: var(--radius-lg);
            transition: transform var(--transition-normal);
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .stats-section {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-blue) 100%);
            padding: 3rem 0;
            color: var(--white);
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .stat-item h3 {
            font-size: 3rem;
            margin-bottom: 0.5rem;
            color: var(--white);
        }
        
        .categories-section {
            padding: 4rem 0;
            background: var(--bg-secondary);
        }
        
        .category-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: all var(--transition-normal);
        }
        
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .category-card-content {
            padding: 1.5rem;
        }
        
        .category-icon {
            width: 100%;
            height: 150px;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-light) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>🎭 Dance Academy</h1>
            <p>Master the art of dance with expert instructors and comprehensive video tutorials</p>
            <p style="font-size: 1.1rem; opacity: 0.9; margin-bottom: 2rem;">
                Learn at your own pace • Track your progress • Join a community of dancers
            </p>
            
            <div class="hero-buttons">
                <a href="student/register.php" class="btn btn-primary btn-lg">
                    🚀 Get Started Free
                </a>
                <a href="student/index.php" class="btn btn-secondary btn-lg">
                    🎓 Student Login
                </a>
            </div>
            
            <div style="margin-top: 2rem; display: flex; gap: 1.5rem; justify-content: center; flex-wrap: wrap;">
                <a href="admin/index.php" style="color: rgba(255,255,255,0.8);">
                    👨‍💼 Admin Portal
                </a>
                <a href="instructor/index.php" style="color: rgba(255,255,255,0.8);">
                    👨‍🏫 Instructor Portal
                </a>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="container">
            <h2 style="color: var(--white);">Join Thousands of Dance Enthusiasts</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <h3><?php echo number_format($total_stats['total_videos'] ?? 0); ?>+</h3>
                    <p>Video Tutorials</p>
                </div>
                <div class="stat-item">
                    <h3><?php echo number_format($total_stats['total_students'] ?? 0); ?>+</h3>
                    <p>Active Students</p>
                </div>
                <div class="stat-item">
                    <h3><?php echo number_format($total_stats['total_instructors'] ?? 0); ?>+</h3>
                    <p>Expert Instructors</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 1rem;">Why Choose Dance Academy?</h2>
            <p style="text-align: center; color: var(--gray); margin-bottom: 2rem;">
                Everything you need to master dance, all in one place
            </p>
            
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">🎥</div>
                    <h3>HD Video Tutorials</h3>
                    <p>High-quality video lessons from professional instructors</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3>Learn Anywhere</h3>
                    <p>Access courses on any device, anytime, anywhere</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Track Progress</h3>
                    <p>Monitor your learning journey with detailed analytics</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>Community</h3>
                    <p>Connect with fellow dancers and instructors</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">⚡</div>
                    <h3>Instant Access</h3>
                    <p>Start learning immediately after enrollment</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🏆</div>
                    <h3>Achievements</h3>
                    <p>Earn badges and track your milestones</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-section">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 1rem;">Explore Dance Styles</h2>
            <p style="text-align: center; color: var(--gray); margin-bottom: 2rem;">
                Choose from a variety of dance styles taught by experts
            </p>
            
            <div class="video-grid">
                <?php foreach ($featured_categories as $category): ?>
                    <div class="category-card">
                        <div class="category-icon">
                            💃
                        </div>
                        <div class="category-card-content">
                            <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            <p><?php echo htmlspecialchars($category['description']); ?></p>
                            <p style="color: var(--primary-blue); font-weight: 600; margin-top: 1rem;">
                                <?php echo $category['class_count']; ?> Classes Available
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section class="stats-section">
        <div class="container">
            <h2 style="color: var(--white); margin-bottom: 1rem;">Ready to Start Your Dance Journey?</h2>
            <p style="color: rgba(255,255,255,0.9); font-size: 1.2rem; margin-bottom: 2rem;">
                Join Dance Academy today and unlock your potential
            </p>
            <a href="student/register.php" class="btn btn-lg" style="background: var(--white); color: var(--primary-blue); padding: 1rem 3rem;">
                Sign Up Now - It's Free! 🎉
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer style="background: var(--dark-gray); color: var(--white); padding: 2rem 0; text-align: center;">
        <div class="container">
            <p>&copy; 2026 Dance Academy. All rights reserved.</p>
            <p style="margin-top: 1rem; color: rgba(255,255,255,0.7);">
                Made with ❤️ for dance enthusiasts worldwide
            </p>
        </div>
    </footer>

    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Add animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.feature-card, .category-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>