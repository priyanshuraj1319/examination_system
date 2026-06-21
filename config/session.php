<?php
// ============================================
// SESSION SECURITY FILE
// ============================================
// Starts session and provides functions to
// protect admin & student pages from
// unauthorized access
// ============================================

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------- ADMIN PROTECTION ----------
// Call this function at the top of every admin page
function require_admin_login() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: ../admin-login.php");
        exit();
    }
}

// ---------- STUDENT PROTECTION ----------
// Call this function at the top of every student page
function require_student_login() {
    if (!isset($_SESSION['student_id'])) {
        header("Location: ../student-login.php");
        exit();
    }
}

// ---------- PREVENT BACK BUTTON CACHE ISSUE ----------
// Stops browser from showing cached protected pages after logout
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>
