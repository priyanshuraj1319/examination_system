<?php
// ============================================
// LANDING PAGE
// ============================================
session_start();

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}
if (isset($_SESSION['student_id'])) {
    header("Location: student/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ExamPortal - Online Examination System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- TOP NAVBAR -->
    <nav class="navbar">
        <div class="navbar-brand">
            <span class="icon">✏️</span>
            <span>ExamPortal</span>
        </div>
        <div class="navbar-actions">
            <a href="admin-login.php" class="btn btn-outline"><span class="icon">🛡️</span> Admin Login</a>
            <a href="student-login.php" class="btn btn-primary"><span class="icon">👤</span> Student Login</a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero">
        <span class="hero-tag">🎓 Online Examination System</span>
        <h1>Conduct Exams with <span class="highlight">Full Confidence</span></h1>
        <p>A secure, modern platform for students to take exams and for admins to manage everything — from questions to results.</p>
        <div class="hero-actions">
            <a href="student-login.php" class="btn btn-primary btn-lg"><span class="icon">👤</span> Login as Student</a>
            <a href="admin-login.php" class="btn btn-outline btn-lg"><span class="icon">🛡️</span> Admin Panel</a>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section class="features">
        <div class="feature-card">
            <span class="icon">🔒</span>
            <h3>Fully Secure</h3>
            <p>Session-based authentication, anti-cheat measures, and tab-switch detection.</p>
        </div>
        <div class="feature-card">
            <span class="icon">⏰</span>
            <h3>Auto Timer</h3>
            <p>Exam automatically submits the moment time runs out — no manual tracking needed.</p>
        </div>
        <div class="feature-card">
            <span class="icon">📊</span>
            <h3>Instant Results</h3>
            <p>Score and performance breakdown shown immediately after submission.</p>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <p>&copy; 2026 ExamPortal — Final Year Project</p>
    </footer>

</body>
</html>
