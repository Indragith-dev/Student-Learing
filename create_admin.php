<?php
require_once 'config.php';

$username = 'admin';
$password = 'admin123';
$email = 'admin@videoplatform.com';

// Generate fresh hash using your PHP
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$conn = getDBConnection();

// Delete existing admin
$conn->query("DELETE FROM admins WHERE username = 'admin'");

// Insert new admin
$stmt = $conn->prepare("INSERT INTO admins (username, password, email) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed_password, $email);

if ($stmt->execute()) {
    echo "<h2>✅ Admin Created Successfully!</h2>";
    echo "<div style='background:#e8f5e9; padding:20px; border-radius:8px; margin:20px 0;'>";
    echo "<strong>Login Credentials:</strong><br>";
    echo "Username: <strong>admin</strong><br>";
    echo "Password: <strong>admin123</strong><br><br>";
    echo "Generated Hash: <code style='word-break:break-all;'>" . $hashed_password . "</code><br>";
    echo "</div>";
    
    // Verify it works
    echo "<h3>Verification Test:</h3>";
    if (password_verify($password, $hashed_password)) {
        echo "<p style='color:green;'>✅ Password verification: <strong>SUCCESS</strong></p>";
    } else {
        echo "<p style='color:red;'>❌ Password verification: <strong>FAILED</strong></p>";
    }
    
    echo "<hr>";
    echo "<a href='debug_login.php' style='padding:10px 20px; background:#2196F3; color:white; text-decoration:none; border-radius:5px; display:inline-block; margin:10px;'>Test Login Debug</a>";
    echo "<a href='admin/login.php' style='padding:10px 20px; background:#4CAF50; color:white; text-decoration:none; border-radius:5px; display:inline-block; margin:10px;'>Go to Admin Login</a>";
} else {
    echo "<h2>❌ Error Creating Admin</h2>";
    echo "<p>Error: " . $stmt->error . "</p>";
}

$stmt->close();
$conn->close();
?>