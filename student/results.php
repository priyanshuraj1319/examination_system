<?php
// ============================================
// STUDENT - MY RESULTS PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "My Results";
$student_id = $_SESSION['student_id'];

// ---------- OVERALL STATS ----------
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM results WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$total_attempted = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM results WHERE student_id = ? AND status = 'pass'");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$total_passed = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = $conn->prepare("SELECT AVG((marks_obtained/total_marks)*100) AS avg_score FROM results WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$avg_row = $stmt->get_result()->fetch_assoc();
$avg_score = $avg_row['avg_score'] ? round($avg_row['avg_score']) : 0;

// ---------- ALL RESULTS (detailed) ----------
$stmt = $conn->prepare("
    SELECT r.id, r.marks_obtained, r.total_marks, r.correct_count, r.wrong_count, r.skipped_count,
           r.time_taken, r.status, r.submitted_at, e.title AS exam_title, s.subject_name
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN subjects s ON e.subject_id = s.id
    WHERE r.student_id = ?
    ORDER BY r.submitted_at DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$results = $stmt->get_result();

include '_header.php';
?>

<div class="stats-grid stats-grid-3">
    <div class="stat-card">
        <div class="stat-num blue"><?php echo $total_attempted; ?></div>
        <div class="stat-lbl">Exams Attempted</div>
    </div>
    <div class="stat-card">
        <div class="stat-num green"><?php echo $total_passed; ?></div>
        <div class="stat-lbl">Exams Passed</div>
    </div>
    <div class="stat-card">
        <div class="stat-num amber"><?php echo $avg_score; ?>%</div>
        <div class="stat-lbl">Average Score</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>My Result History</h3>
    </div>

    <?php if ($results->num_rows > 0): ?>
        <?php while ($r = $results->fetch_assoc()): ?>
        <?php $percent = round(($r['marks_obtained'] / $r['total_marks']) * 100); ?>
        <div class="result-history-item">
            <div class="result-score-circle <?php echo $r['status'] === 'pass' ? 'pass-circle' : 'fail-circle'; ?>">
                <span class="result-percent"><?php echo $percent; ?>%</span>
            </div>
            <div class="result-info">
                <p class="exam-title"><?php echo htmlspecialchars($r['exam_title']); ?></p>
                <p class="exam-meta">
                    <span class="icon">📘</span> <?php echo htmlspecialchars($r['subject_name']); ?>
                    &nbsp;|&nbsp; <?php echo date("d M Y, h:i A", strtotime($r['submitted_at'])); ?>
                </p>
                <div class="result-tags">
                    <span class="badge badge-green">✓ <?php echo $r['correct_count']; ?> Correct</span>
                    <span class="badge badge-red">✗ <?php echo $r['wrong_count']; ?> Wrong</span>
                    <span class="badge badge-amber">— <?php echo $r['skipped_count']; ?> Skipped</span>
                </div>
            </div>
            <div class="result-marks">
                <p class="marks-big"><?php echo $r['marks_obtained']; ?>/<?php echo $r['total_marks']; ?></p>
                <?php if ($r['status'] === 'pass'): ?>
                    <span class="badge badge-green">Passed</span>
                <?php else: ?>
                    <span class="badge badge-red">Failed</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="empty-text">You haven't taken any exams yet. <a href="exams.php">View available exams</a>.</p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
