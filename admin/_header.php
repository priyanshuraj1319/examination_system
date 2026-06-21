<?php
// ============================================
// ADMIN SIDEBAR + TOPBAR (Reusable Component)
// Include this at the top of every admin page
// AFTER calling require_admin_login()
// ============================================
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Admin'; ?> - ExamPortal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-brand">
            <span class="icon">✏️</span>
            <span>ExamPortal</span>
            <span class="badge badge-red">Admin</span>
        </div>
        <div class="topbar-user">
            <span class="icon">🔔</span>
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
        </div>
    </header>

    <div class="dashboard-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <a href="dashboard.php" class="sidebar-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                <span class="icon">📋</span> Dashboard
            </a>
            <a href="students.php" class="sidebar-link <?php echo $current_page === 'students' ? 'active' : ''; ?>">
                <span class="icon">👤</span> Students
            </a>
            <a href="subjects.php" class="sidebar-link <?php echo $current_page === 'subjects' ? 'active' : ''; ?>">
                <span class="icon">📘</span> Subjects
            </a>
            <a href="questions.php" class="sidebar-link <?php echo $current_page === 'questions' ? 'active' : ''; ?>">
                <span class="icon">❓</span> Questions
            </a>
            <a href="exams.php" class="sidebar-link <?php echo $current_page === 'exams' ? 'active' : ''; ?>">
                <span class="icon">📄</span> Exams
            </a>
            <a href="results.php" class="sidebar-link <?php echo $current_page === 'results' ? 'active' : ''; ?>">
                <span class="icon">📊</span> Results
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
