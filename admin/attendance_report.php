<?php
require_once '../config.php';

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

$conn = getDBConnection();

$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$attendance = $conn->query("SELECT a.*, s.student_id, s.name 
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    WHERE a.date = '$date_filter'
    ORDER BY a.login_time ASC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="dashboard">
        <h1>Attendance Report</h1>
        
        <div class="filter-section">
            <form method="GET" class="date-filter">
                <label>Select Date:</label>
                <input type="date" name="date" value="<?php echo $date_filter; ?>" class="form-control">
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Login Time</th>
                        <th>Logout Time</th>
                        <th>Total Time (mins)</th>
                        <th>Videos Watched</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($attendance->num_rows > 0): ?>
                        <?php while ($record = $attendance->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($record['name']); ?></td>
                            <td><?php echo date('H:i:s', strtotime($record['login_time'])); ?></td>
                            <td><?php echo $record['logout_time'] ? date('H:i:s', strtotime($record['logout_time'])) : 'Active'; ?></td>
                            <td><?php echo round($record['total_time'] / 60, 2); ?></td>
                            <td><?php echo $record['videos_watched']; ?></td>
                            <td>
                                <span class="status-badge active">Present</span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No attendance records for this date</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="export-options">
            <button onclick="window.print()" class="btn btn-success">Print Report</button>
        </div>
    </div>
</body>
</html>