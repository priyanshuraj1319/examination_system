<?php
// ============================================
// STUDENT LOGOUT
// ============================================
session_start();

unset($_SESSION['student_id']);
unset($_SESSION['student_name']);

session_destroy();

header("Location: ../student-login.php");
exit();
?>
