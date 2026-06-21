<?php
// ============================================
// DATABASE CONNECTION FILE
// ============================================
// This file connects PHP to MySQL database
// Used by every other PHP file in this project
// ============================================

$db_host = "localhost";      // XAMPP default host
$db_user = "root";           // XAMPP default username
$db_pass = "";                // XAMPP default password (empty)
$db_name = "online_exam_system";

// Create connection using MySQLi
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Set charset to avoid encoding issues
$conn->set_charset("utf8mb4");
?>
