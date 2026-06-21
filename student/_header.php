<?php
// ============================================
// STUDENT SIDEBAR + TOPBAR (Reusable Component)
// Include this at the top of every student page
// AFTER calling require_student_login()
// ============================================
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Student'; ?> - ExamPortal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-brand">
            <span class="icon">✏️</span>
            <span>ExamPortal</span>
            <span class="badge badge-blue">Student</span>
        </div>
        <div class="topbar-user">
            <span><?php echo htmlspecialchars($_SESSION['student_name']); ?></span>
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['student_name'], 0, 2)); ?></div>
        </div>
    </header>

    <div class="dashboard-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <a href="dashboard.php" class="sidebar-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                <span class="icon">📋</span> Dashboard
            </a>
            <a href="exams.php" class="sidebar-link <?php echo $current_page === 'exams' ? 'active' : ''; ?>">
                <span class="icon">📄</span> My Exams
            </a>
            <a href="results.php" class="sidebar-link <?php echo $current_page === 'results' ? 'active' : ''; ?>">
                <span class="icon">📊</span> My Results
            </a>
            <a href="profile.php" class="sidebar-link <?php echo $current_page === 'profile' ? 'active' : ''; ?>">
                <span class="icon">👤</span> Profile
            </a>
            <div class="sidebar-divider"></div>
            <a href="logout.php" class="sidebar-link logout-link">
                <span class="icon">🚪</span> Logout
            </a>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">
