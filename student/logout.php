<?php
// This file works for both admin and student logout
// Place it in both admin/ and student/ directories

require_once '../config.php';

// Update logout time for students
if (isset($_SESSION['student_id'])) {
    $conn = getDBConnection();
    $student_id = $_SESSION['student_id'];
    $date = date('Y-m-d');
    $conn->query("UPDATE attendance SET logout_time = NOW() WHERE student_id = $student_id AND date = '$date'");
    $conn->close();
}

session_destroy();
redirect('../index.php');
?>