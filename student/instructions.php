<?php
// ============================================
// EXAM INSTRUCTIONS PAGE
// Shown before student starts the actual exam
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "Exam Instructions";
$student_id = $_SESSION['student_id'];
$exam_id = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : 0;

if ($exam_id <= 0) {
    header("Location: exams.php");
    exit();
}

// ---------- CHECK IF ALREADY ATTEMPTED ----------
$stmt = $conn->prepare("SELECT id FROM results WHERE student_id = ? AND exam_id = ?");
$stmt->bind_param("ii", $student_id, $exam_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    // Already attempted - redirect to results
    header("Location: results.php");
    exit();
}

// ---------- FETCH EXAM DETAILS ----------
$stmt = $conn->prepare("
    SELECT e.id, e.title, e.duration_minutes, e.total_marks, e.pass_marks, e.status, s.subject_name,
           (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS question_count
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    WHERE e.id = ?
");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$exam = $stmt->get_result()->fetch_assoc();

if (!$exam || $exam['status'] !== 'active') {
    header("Location: exams.php");
    exit();
}

include '_header.php';
?>

<div class="card instructions-card">
    <div class="instructions-header">
        <h2><?php echo htmlspecialchars($exam['title']); ?></h2>
        <p class="exam-meta"><span class="icon">📘</span> <?php echo htmlspecialchars($exam['subject_name']); ?></p>
    </div>

    <div class="instructions-stats">
        <div class="instructions-stat">
            <p class="instructions-stat-num"><?php echo $exam['question_count']; ?></p>
            <p class="instructions-stat-lbl">Questions</p>
        </div>
        <div class="instructions-stat">
            <p class="instructions-stat-num"><?php echo $exam['duration_minutes']; ?></p>
            <p class="instructions-stat-lbl">Minutes</p>
        </div>
        <div class="instructions-stat">
            <p class="instructions-stat-num"><?php echo $exam['total_marks']; ?></p>
            <p class="instructions-stat-lbl">Total Marks</p>
        </div>
        <div class="instructions-stat">
            <p class="instructions-stat-num"><?php echo $exam['pass_marks']; ?></p>
            <p class="instructions-stat-lbl">Pass Marks</p>
        </div>
    </div>

    <div class="instructions-rules">
        <h3>📋 Instructions — Please Read Carefully</h3>
        <ul>
            <li>The exam will automatically <b>submit</b> when the timer reaches zero.</li>
            <li>Do not <b>switch tabs or minimize the browser</b> — this may be flagged as suspicious activity.</li>
            <li>Once submitted, you <b>cannot retake</b> this exam.</li>
            <li>Make sure you have a <b>stable internet connection</b> before starting.</li>
            <li>Use the <b>question navigator</b> to jump between questions at any time.</li>
            <li>You can <b>change your answer</b> any number of times before final submission.</li>
            <li>Click <b>"Submit Exam"</b> only when you are sure — this action is final.</li>
        </ul>
    </div>

    <div class="instructions-confirm">
        <label class="confirm-checkbox">
            <input type="checkbox" id="agreeCheckbox" onchange="toggleStartButton()">
            I have read and understood the instructions above.
        </label>
    </div>

    <button id="startBtn" class="btn btn-primary btn-block" disabled onclick="startExam()">
        <span class="icon">▶️</span> Start Exam
    </button>
</div>

<script>
function toggleStartButton() {
    document.getElementById('startBtn').disabled = !document.getElementById('agreeCheckbox').checked;
}
function startExam() {
    window.location.href = 'exam-hall.php?exam_id=<?php echo $exam_id; ?>';
}
</script>

<?php include '_footer.php'; ?>
