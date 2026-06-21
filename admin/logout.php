<?php
// ============================================
// ADMIN LOGOUT
// ============================================
session_start();

// Remove only admin session data
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);

// Destroy session completely
session_destroy();

// Redirect to admin login
header("Location: ../admin-login.php");
exit();
?>
