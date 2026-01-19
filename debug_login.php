<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

echo "<h2>Login Debug Test</h2>";

// Test 1: Database Connection
echo "<h3>1. Database Connection</h3>";
try {
    $conn = getDBConnection();
    echo "✅ Database connected successfully<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check if admin exists
echo "<h3>2. Admin User Check</h3>";
$result = $conn->query("SELECT * FROM admins WHERE username = 'admin'");
if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "✅ Admin user found<br>";
    echo "ID: " . $admin['id'] . "<br>";
    echo "Username: " . $admin['username'] . "<br>";
    echo "Email: " . $admin['email'] . "<br>";
    echo "Password hash: " . substr($admin['password'], 0, 60) . "...<br>";
} else {
    echo "❌ Admin user NOT found<br>";
    exit;
}

// Test 3: Password Verification
echo "<h3>3. Password Verification</h3>";
$test_password = 'admin123';
$stored_hash = $admin['password'];

echo "Testing password: <strong>$test_password</strong><br>";
echo "Stored hash: " . $stored_hash . "<br><br>";

if (password_verify($test_password, $stored_hash)) {
    echo "✅ <strong style='color:green;'>Password verification SUCCESS!</strong><br>";
    echo "The password 'admin123' matches the stored hash.<br>";
} else {
    echo "❌ <strong style='color:red;'>Password verification FAILED!</strong><br>";
    echo "The password 'admin123' does NOT match the stored hash.<br><br>";
    
    // Generate new hash
    $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
    echo "<h4>Solution: Run this SQL:</h4>";
    echo "<textarea rows='3' cols='100' style='font-family:monospace; padding:10px;'>";
    echo "UPDATE admins SET password = '$new_hash' WHERE username = 'admin';";
    echo "</textarea><br>";
    echo "<button onclick=\"navigator.clipboard.writeText(this.previousElementSibling.value)\">Copy SQL</button>";
}

// Test 4: Simulate Login Process
echo "<h3>4. Simulate Login Process</h3>";
$username = 'admin';
$password = 'admin123';

$stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $admin = $result->fetch_assoc();
    if (password_verify($password, $admin['password'])) {
        echo "✅ <strong style='color:green;'>LOGIN WOULD SUCCEED!</strong><br>";
        echo "Session would be created with:<br>";
        echo "- admin_id: " . $admin['id'] . "<br>";
        echo "- admin_username: " . $admin['username'] . "<br>";
    } else {
        echo "❌ <strong style='color:red;'>LOGIN WOULD FAIL - Password mismatch</strong><br>";
    }
} else {
    echo "❌ <strong style='color:red;'>LOGIN WOULD FAIL - User not found</strong><br>";
}

$stmt->close();
$conn->close();

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If all tests pass ✅, try logging in at: <a href='admin/login.php'>admin/login.php</a></li>";
echo "<li>If password verification fails ❌, run the SQL query shown above</li>";
echo "<li>Make sure cookies are enabled in your browser</li>";
echo "<li>Try clearing your browser cache and cookies</li>";
echo "</ol>";
?>