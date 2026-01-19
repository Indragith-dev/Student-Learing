<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$conn = getDBConnection();

// Handle status toggle
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $new_status = $_GET['toggle'] == 'active' ? 'inactive' : 'active';
    $conn->query("UPDATE students SET status = '$new_status' WHERE id = $id");
    redirect('manage_students.php');
}

$students = $conn->query("SELECT s.*, 
    COUNT(DISTINCT wh.video_id) as videos_watched,
    COUNT(DISTINCT a.id) as attendance_days
    FROM students s
    LEFT JOIN watch_history wh ON s.id = wh.student_id
    LEFT JOIN attendance a ON s.id = a.student_id
    GROUP BY s.id
    ORDER BY s.created_at DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <h1>Manage Students</h1>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Videos Watched</th>
                        <th>Attendance Days</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($student = $students->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                        <td><?php echo htmlspecialchars($student['phone']); ?></td>
                        <td><?php echo $student['videos_watched']; ?></td>
                        <td><?php echo $student['attendance_days']; ?></td>
                        <td>
                            <span class="status-badge <?php echo $student['status']; ?>">
                                <?php echo ucfirst($student['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                        <td>
                            <a href="?toggle=<?php echo $student['status']; ?>&id=<?php echo $student['id']; ?>" 
                               class="btn-sm <?php echo $student['status'] == 'active' ? 'btn-danger' : 'btn-success'; ?>">
                                <?php echo $student['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>
                            </a>
                            <a href="student_detail.php?id=<?php echo $student['id']; ?>" class="btn-sm">View Details</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>