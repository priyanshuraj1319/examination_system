<?php
// ============================================
// ADMIN - RESULT DETAIL (per student answer review)
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Result Detail";
$result_id = isset($_GET['result_id']) ? (int) $_GET['result_id'] : 0;

if ($result_id <= 0) {
    header("Location: results.php");
    exit();
}

// ---------- FETCH RESULT + STUDENT + EXAM INFO ----------
$stmt = $conn->prepare("
    SELECT r.*, s.name AS student_name, s.roll_number, s.email,
           e.title AS exam_title, sub.subject_name
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN exams e ON r.exam_id = e.id
    JOIN subjects sub ON e.subject_id = sub.id
    WHERE r.id = ?
");
$stmt->bind_param("i", $result_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    header("Location: results.php");
    exit();
}

// ---------- FETCH PER-QUESTION ANSWERS ----------
$stmt = $conn->prepare("
    SELECT sa.selected_option, sa.is_correct, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.marks
    FROM student_answers sa
    JOIN questions q ON sa.question_id = q.id
    WHERE sa.result_id = ?
    ORDER BY sa.id ASC
");
$stmt->bind_param("i", $result_id);
$stmt->execute();
$answers = $stmt->get_result();

$percent = round(($result['marks_obtained'] / $result['total_marks']) * 100);
$minutes = floor($result['time_taken'] / 60);
$seconds = $result['time_taken'] % 60;

include '_header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>Result Overview</h3>
        <a href="results.php" class="btn btn-sm">← Back to Results</a>
    </div>

    <div class="result-overview-grid">
        <div>
            <p class="student-name-cell" style="margin-bottom:6px;">
                <span class="avatar"><?php echo strtoupper(substr($result['student_name'], 0, 2)); ?></span>
                <span>
                    <b><?php echo htmlspecialchars($result['student_name']); ?></b><br>
                    <span style="font-size:12px;color:var(--text-muted)">Roll: <?php echo htmlspecialchars($result['roll_number']); ?></span>
                </span>
            </p>
            <p class="exam-meta"><span class="icon">📄</span> <?php echo htmlspecialchars($result['exam_title']); ?> &nbsp;|&nbsp; <span class="icon">📘</span> <?php echo htmlspecialchars($result['subject_name']); ?></p>
            <p class="exam-meta">Submitted: <?php echo date("d M Y, h:i A", strtotime($result['submitted_at'])); ?> &nbsp;|&nbsp; Time Taken: <?php echo $minutes; ?>m <?php echo $seconds; ?>s</p>
        </div>
        <div class="result-score-box <?php echo $result['status'] === 'pass' ? 'pass-circle' : 'fail-circle'; ?>">
            <span class="result-circle-percent"><?php echo $percent; ?>%</span>
            <span><?php echo $result['marks_obtained']; ?>/<?php echo $result['total_marks']; ?></span>
        </div>
    </div>

    <div class="stats-grid stats-grid-3" style="margin-top:16px;">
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
</div>

<div class="card">
    <div class="card-header">
        <h3>Question-by-Question Review</h3>
    </div>

    <?php $i = 1; while ($a = $answers->fetch_assoc()): ?>
    <div class="question-card review-card <?php echo $a['is_correct'] ? 'review-correct' : ($a['selected_option'] === 'None' ? 'review-skipped' : 'review-wrong'); ?>">
        <div class="question-card-head">
            <span class="badge badge-amber"><?php echo $a['marks']; ?> marks</span>
            <?php if ($a['is_correct']): ?>
                <span class="badge badge-green">✅ Correct</span>
            <?php elseif ($a['selected_option'] === 'None'): ?>
                <span class="badge badge-amber">— Skipped</span>
            <?php else: ?>
                <span class="badge badge-red">❌ Wrong</span>
            <?php endif; ?>
        </div>
        <p class="question-text"><b>Q<?php echo $i++; ?>.</b> <?php echo htmlspecialchars($a['question_text']); ?></p>
        <div class="options-grid">
            <?php
            $opts = ['A' => $a['option_a'], 'B' => $a['option_b'], 'C' => $a['option_c'], 'D' => $a['option_d']];
            foreach ($opts as $letter => $text):
                $classes = [];
                if ($letter === $a['correct_option']) $classes[] = 'correct';
                if ($letter === $a['selected_option'] && $letter !== $a['correct_option']) $classes[] = 'student-wrong-pick';
            ?>
                <div class="option-item <?php echo implode(' ', $classes); ?>">
                    <?php echo $letter; ?>. <?php echo htmlspecialchars($text); ?>
                    <?php if ($letter === $a['selected_option']): ?>
                        <span class="picked-tag">Student's answer</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php include '_footer.php'; ?>
