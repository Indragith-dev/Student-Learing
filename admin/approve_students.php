<?php
/**
 * admin/approve_students.php
 * Admin page to approve/reject student registrations
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

secure_session_start();
require_role('admin', 'index.php');

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)$_POST['student_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        // Approve student
        $sql = "UPDATE students SET status = 'approved' WHERE student_id = ?";
        db_execute($sql, "i", [$student_id]);
        
        // Update user status
        $sql = "UPDATE users u 
                JOIN students s ON u.user_id = s.user_id 
                SET u.status = 'active' 
                WHERE s.student_id = ?";
        db_execute($sql, "i", [$student_id]);
        
        // Get student details for notification
        $student = get_student($student_id);
        
        // Auto-enroll in category classes
        $sql = "INSERT INTO enrollments (student_id, class_id, enrollment_date, status)
                SELECT ?, class_id, CURDATE(), 'active'
                FROM classes
                WHERE category_id = ? AND is_active = 1";
        db_execute($sql, "ii", [$student_id, $student['category_id']]);
        
        // Create notification
        $sql = "SELECT user_id FROM students WHERE student_id = ?";
        $result = db_fetch_one($sql, "i", [$student_id]);
        create_notification(
            $result['user_id'],
            'Registration Approved! 🎉',
            'Your registration has been approved. You can now access all courses in your chosen category.',
            'success'
        );
        
        set_flash_message('Student approved successfully!', 'success');
        
    } elseif ($action === 'reject') {
        // Reject student
        $sql = "UPDATE students SET status = 'rejected' WHERE student_id = ?";
        db_execute($sql, "i", [$student_id]);
        
        // Create notification
        $sql = "SELECT user_id FROM students WHERE student_id = ?";
        $result = db_fetch_one($sql, "i", [$student_id]);
        create_notification(
            $result['user_id'],
            'Registration Status',
            'Your registration could not be approved at this time. Please contact support for more information.',
            'warning'
        );
        
        set_flash_message('Student rejected.', 'warning');
    }
    
    redirect('approve_students.php');
}

// Get pending students
$pending_students = db_fetch_all("
    SELECT s.*, c.category_name, u.username
    FROM students s
    LEFT JOIN categories c ON s.category_id = c.category_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.status = 'pending'
    ORDER BY s.registration_date DESC
");

// Get recently approved/rejected students
$recent_students = db_fetch_all("
    SELECT s.*, c.category_name, u.username
    FROM students s
    LEFT JOIN categories c ON s.category_id = c.category_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.status IN ('approved', 'rejected')
    ORDER BY s.registration_date DESC
    LIMIT 20
");

$admin_user = get_user_by_id($_SESSION['user_id']);
$flash = get_flash_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Students - Admin - Dance Academy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .main-content {
            margin-top: 80px;
            padding: 2rem;
            background: var(--bg-secondary);
            min-height: calc(100vh - 80px);
        }
        
        .student-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-md);
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1.5rem;
            align-items: center;
        }
        
        .student-info h4 {
            margin: 0 0 0.5rem 0;
            color: var(--dark-gray);
        }
        
        .student-info p {
            margin: 0.25rem 0;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .student-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: var(--success);
            color: var(--white);
        }
        
        .alert-warning {
            background: var(--warning);
            color: var(--dark-gray);
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar scrolled">
        <div class="navbar-brand">
            <div class="logo-icon">🎭</div>
            <h1>Dance Academy</h1>
        </div>
        
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="master_data.php">Master Data</a></li>
            <li><a href="upload_video.php">Upload Video</a></li>
            <li><a href="approve_students.php" class="active">
                Approvals
                <?php if (count($pending_students) > 0): ?>
                    <span class="badge badge-danger"><?php echo count($pending_students); ?></span>
                <?php endif; ?>
            </a></li>
            <li><a href="performance.php">Performance</a></li>
        </ul>
        
        <div class="navbar-user">
            <div class="user-avatar" title="<?php echo htmlspecialchars($admin_user['username']); ?>">
                <?php echo strtoupper(substr($admin_user['username'], 0, 1)); ?>
            </div>
            <a href="../logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <?php echo htmlspecialchars($flash['text']); ?>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <h1>Student Approvals</h1>
                <p>Review and approve student registrations</p>
            </div>

            <!-- Pending Students Section -->
            <div class="card" style="margin-bottom: 2rem;">
                <div class="card-header">
                    <h3 style="margin: 0; color: var(--white);">
                        ⏳ Pending Approvals (<?php echo count($pending_students); ?>)
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($pending_students)): ?>
                        <div style="text-align: center; padding: 3rem; color: var(--gray);">
                            <div style="font-size: 4rem; margin-bottom: 1rem;">✅</div>
                            <h3>All Caught Up!</h3>
                            <p>No pending student approvals at the moment.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pending_students as $student): ?>
                            <div class="student-card">
                                <div class="student-info">
                                    <h4>📝 <?php echo htmlspecialchars($student['full_name']); ?></h4>
                                    <p><strong>Username:</strong> <?php echo htmlspecialchars($student['username']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone'] ?: 'Not provided'); ?></p>
                                    <p><strong>Interested Category:</strong> 
                                        <span class="badge badge-primary">
                                            <?php echo htmlspecialchars($student['category_name'] ?: 'Not selected'); ?>
                                        </span>
                                    </p>
                                    <p><strong>Registration Date:</strong> 
                                        <?php echo date('M j, Y', strtotime($student['registration_date'])); ?>
                                    </p>
                                </div>
                                
                                <div class="student-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-success" onclick="return confirm('Approve this student?');">
                                            ✅ Approve
                                        </button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Reject this student?');">
                                            ❌ Reject
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recently Processed Students -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: var(--white);">
                        📋 Recently Processed
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_students)): ?>
                        <p style="text-align: center; color: var(--gray); padding: 2rem;">
                            No recently processed students.
                        </p>
                    <?php else: ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Category</th>
                                        <th>Registration Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_students as $student): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($student['full_name']); ?></strong><br>
                                                <small style="color: var(--gray);">
                                                    <?php echo htmlspecialchars($student['username']); ?>
                                                </small>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    <?php echo htmlspecialchars($student['category_name'] ?: 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($student['registration_date'])); ?></td>
                                            <td>
                                                <?php if ($student['status'] === 'approved'): ?>
                                                    <span class="badge badge-success">✅ Approved</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">❌ Rejected</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Auto-hide flash messages
        document.addEventListener('DOMContentLoaded', function() {
            const alert = document.querySelector('.alert');
            if (alert) {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            }
        });
    </script>
</body>
</html>