<?php
// ============================================
// ADMIN DASHBOARD
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login(); // Block access if not logged in as admin

$page_title = "Dashboard";

// ---------- FETCH STATS ----------
$total_students = $conn->query("SELECT COUNT(*) AS cnt FROM students")->fetch_assoc()['cnt'];
$active_exams = $conn->query("SELECT COUNT(*) AS cnt FROM exams WHERE status = 'active'")->fetch_assoc()['cnt'];
$total_questions = $conn->query("SELECT COUNT(*) AS cnt FROM questions")->fetch_assoc()['cnt'];
$total_exams = $conn->query("SELECT COUNT(*) AS cnt FROM exams")->fetch_assoc()['cnt'];

// Average score across all results
$avg_result = $conn->query("SELECT AVG((marks_obtained/total_marks)*100) AS avg_score FROM results");
$avg_score_row = $avg_result->fetch_assoc();
$avg_score = $avg_score_row['avg_score'] ? round($avg_score_row['avg_score']) : 0;

// ---------- FETCH RECENT EXAMS ----------
$recent_exams = $conn->query("
    SELECT e.id, e.title, s.subject_name, e.status,
           (SELECT COUNT(*) FROM results r WHERE r.exam_id = e.id) AS student_count
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    ORDER BY e.created_at DESC
    LIMIT 5
");

include '_header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-num blue"><?php echo $total_students; ?></div>
        <div class="stat-lbl"><span class="icon">👤</span> Total Students</div>
    </div>
    <div class="stat-card">
        <div class="stat-num green"><?php echo $active_exams; ?></div>
        <div class="stat-lbl"><span class="icon">📄</span> Active Exams</div>
    </div>
    <div class="stat-card">
        <div class="stat-num amber"><?php echo $total_questions; ?></div>
        <div class="stat-lbl"><span class="icon">❓</span> Questions</div>
    </div>
    <div class="stat-card">
        <div class="stat-num red"><?php echo $avg_score; ?>%</div>
        <div class="stat-lbl"><span class="icon">📊</span> Avg Score</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Recent Exams</h3>
        <a href="exams.php" class="btn btn-primary btn-sm"><span class="icon">➕</span> New Exam</a>
    </div>

    <?php if ($recent_exams->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr><th>Exam</th><th>Subject</th><th>Status</th><th>Students Attempted</th></tr>
            </thead>
            <tbody>
                <?php while ($exam = $recent_exams->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($exam['title']); ?></td>
                    <td><?php echo htmlspecialchars($exam['subject_name']); ?></td>
                    <td>
                        <?php
                        $badge_class = $exam['status'] === 'active' ? 'badge-green' : ($exam['status'] === 'upcoming' ? 'badge-amber' : 'badge-red');
                        echo "<span class='badge $badge_class'>" . ucfirst($exam['status']) . "</span>";
                        ?>
                    </td>
                    <td><?php echo $exam['student_count']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-text">No exams created yet. <a href="exams.php">Create your first exam</a>.</p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
