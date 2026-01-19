<?php
require_once '../config.php';

if (isStudentLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = sanitize($_POST['student_id']);
    $password = $_POST['password'];
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, student_id, name, email, password FROM students WHERE student_id = ? AND status = 'active'");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $student = $result->fetch_assoc();
        if (password_verify($password, $student['password'])) {
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_name'] = $student['name'];
            $_SESSION['student_email'] = $student['email'];
            
            // Mark attendance
            $date = date('Y-m-d');
            $check_attendance = $conn->query("SELECT id FROM attendance WHERE student_id = {$student['id']} AND date = '$date'");
            
            if ($check_attendance->num_rows == 0) {
                $conn->query("INSERT INTO attendance (student_id, date) VALUES ({$student['id']}, '$date')");
            }
            
            redirect('dashboard.php');
        } else {
            $error = 'Invalid credentials';
        }
    } else {
        $error = 'Invalid credentials or account inactive';
    }
    
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>👨‍🎓 Student Login</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Student ID</label>
                    <input type="text" name="student_id" required class="form-control" placeholder="STU001">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required class="form-control">
                </div>
                
                <button type="submit" class="btn btn-success btn-block">Login</button>
            </form>
            
            <div class="login-footer">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
                <a href="../forgot_password.php?type=student">Forgot Password?</a>
                <br><br>
                <a href="../index.php">← Back to Home</a>
            </div>
            
            <div class="demo-info">
                <p><strong>Demo Credentials:</strong></p>
                <p>Student ID: STU001 | Password: student123</p>
            </div>
        </div>
    </div>
</body>
</html>