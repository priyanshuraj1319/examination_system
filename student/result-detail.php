<?php
// ============================================
// RESULT DETAIL - Shown immediately after exam submission
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "Exam Result";
$student_id = $_SESSION['student_id'];
$result_id = isset($_GET['result_id']) ? (int) $_GET['result_id'] : 0;

// ---------- FETCH RESULT (must belong to this student) ----------
$stmt = $conn->prepare("
    SELECT r.*, e.title AS exam_title, s.subject_name
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN subjects s ON e.subject_id = s.id
    WHERE r.id = ? AND r.student_id = ?
");
$stmt->bind_param("ii", $result_id, $student_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    header("Location: results.php");
    exit();
}

$percent = round(($result['marks_obtained'] / $result['total_marks']) * 100);
$minutes = floor($result['time_taken'] / 60);
$seconds = $result['time_taken'] % 60;

include '_header.php';
?>

<div class="card result-detail-card">
    <p class="result-exam-title"><?php echo htmlspecialchars($result['exam_title']); ?></p>
    <p class="exam-meta" style="text-align:center;margin-bottom:20px;"><?php echo htmlspecialchars($result['subject_name']); ?></p>

    <div class="result-circle-big <?php echo $result['status'] === 'pass' ? 'pass-circle' : 'fail-circle'; ?>">
        <span class="result-circle-percent"><?php echo $percent; ?>%</span>
        <span class="result-circle-label">Score</span>
    </div>

    <div style="text-align:center;margin:16px 0;">
        <?php if ($result['status'] === 'pass'): ?>
            <span class="badge badge-green badge-lg">✅ Passed</span>
        <?php else: ?>
            <span class="badge badge-red badge-lg">❌ Failed</span>
        <?php endif; ?>
    </div>

    <div class="stats-grid stats-grid-3">
        <div class="stat-card">
            <div class="stat-num green"><?php echo $result['correct_count']; ?></div>
            <div class="stat-lbl">Correct</div>
        </div>
        <div class="stat-card">
            <div class="stat-num red"><?php echo $result['wrong_count']; ?></div>
            <div class="stat-lbl">Wrong</div>
        </div>
        <div class="stat-card">
            <div class="stat-num amber"><?php echo $result['skipped_count']; ?></div>
            <div class="stat-lbl">Skipped</div>
        </div>
    </div>

    <table class="data-table" style="margin-top:16px;">
        <tr><td>Total Marks</td><td style="text-align:right"><b><?php echo $result['total_marks']; ?></b></td></tr>
        <tr><td>Marks Obtained</td><td style="text-align:right"><b><?php echo $result['marks_obtained']; ?></b></td></tr>
        <tr><td>Time Taken</td><td style="text-align:right"><b><?php echo $minutes; ?> min <?php echo $seconds; ?> sec</b></td></tr>
        <tr><td>Submitted At</td><td style="text-align:right"><b><?php echo date("d M Y, h:i A", strtotime($result['submitted_at'])); ?></b></td></tr>
    </table>

    <div class="result-actions">
        <a href="dashboard.php" class="btn btn-primary btn-block">
            <span class="icon">📋</span> Go to Dashboard
        </a>
    </div>
</div>

<?php include '_footer.php'; ?>
