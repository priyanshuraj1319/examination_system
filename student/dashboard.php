<?php
// ============================================
// STUDENT DASHBOARD
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "Dashboard";
$student_id = $_SESSION['student_id'];

// ---------- STATS ----------
// Exams the student has NOT yet attempted, that are currently active
$stmt = $conn->prepare("
    SELECT COUNT(*) AS cnt FROM exams e
    WHERE e.status = 'active'
    AND e.id NOT IN (SELECT exam_id FROM results WHERE student_id = ?)
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$upcoming_count = $stmt->get_result()->fetch_assoc()['cnt'];

// Average score across all of this student's results
$stmt = $conn->prepare("SELECT AVG((marks_obtained/total_marks)*100) AS avg_score FROM results WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$avg_row = $stmt->get_result()->fetch_assoc();
$avg_score = $avg_row['avg_score'] ? round($avg_row['avg_score']) : 0;

// Total exams completed
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM results WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$completed_count = $stmt->get_result()->fetch_assoc()['cnt'];

// ---------- AVAILABLE EXAMS (active + upcoming, not yet attempted) ----------
$stmt = $conn->prepare("
    SELECT e.id, e.title, e.duration_minutes, e.start_datetime, e.status, s.subject_name
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    WHERE e.id NOT IN (SELECT exam_id FROM results WHERE student_id = ?)
    AND e.status IN ('active', 'upcoming')
    ORDER BY e.start_datetime ASC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$available_exams = $stmt->get_result();

include '_header.php';
?>

<div class="stats-grid stats-grid-3">
    <div class="stat-card">
        <div class="stat-num blue"><?php echo $upcoming_count; ?></div>
        <div class="stat-lbl">Available Exams</div>
    </div>
    <div class="stat-card">
        <div class="stat-num green"><?php echo $avg_score; ?>%</div>
        <div class="stat-lbl">Average Score</div>
    </div>
    <div class="stat-card">
        <div class="stat-num amber"><?php echo $completed_count; ?></div>
        <div class="stat-lbl">Exams Completed</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Available Exams</h3>
    </div>

    <?php if ($available_exams->num_rows > 0): ?>
        <?php while ($exam = $available_exams->fetch_assoc()): ?>
        <div class="exam-list-item">
            <div>
                <p class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></p>
                <p class="exam-meta">
                    <span class="icon">📘</span> <?php echo htmlspecialchars($exam['subject_name']); ?>
                    &nbsp;|&nbsp; <span class="icon">⏰</span> <?php echo $exam['duration_minutes']; ?> min
                    &nbsp;|&nbsp; <span class="icon">📅</span> <?php echo date("d M Y, h:i A", strtotime($exam['start_datetime'])); ?>
                </p>
            </div>
            <?php if ($exam['status'] === 'active'): ?>
                <a href="instructions.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-primary btn-sm">
                    Start Exam
                </a>
            <?php else: ?>
                <button class="btn btn-sm" disabled>
                    Upcoming
                </button>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="empty-text">No exams available right now. Check back later!</p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
