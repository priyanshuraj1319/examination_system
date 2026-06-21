<?php
// ============================================
// EXAM HALL - Where student takes the exam
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "Exam Hall";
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
    header("Location: results.php");
    exit();
}

// ---------- FETCH EXAM DETAILS ----------
$stmt = $conn->prepare("SELECT id, title, duration_minutes, status FROM exams WHERE id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$exam = $stmt->get_result()->fetch_assoc();

if (!$exam || $exam['status'] !== 'active') {
    header("Location: exams.php");
    exit();
}

// ---------- FETCH ALL QUESTIONS FOR THIS EXAM ----------
$stmt = $conn->prepare("
    SELECT q.id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.marks
    FROM exam_questions eq
    JOIN questions q ON eq.question_id = q.id
    WHERE eq.exam_id = ?
    ORDER BY q.id ASC
");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$questions_result = $stmt->get_result();
$questions = [];
while ($row = $questions_result->fetch_assoc()) {
    $questions[] = $row;
}

if (count($questions) === 0) {
    header("Location: exams.php");
    exit();
}

$duration_seconds = $exam['duration_minutes'] * 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Hall - <?php echo htmlspecialchars($exam['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

    <!-- EXAM TOPBAR -->
    <header class="topbar exam-topbar">
        <div>
            <p class="exam-topbar-title"><?php echo htmlspecialchars($exam['title']); ?></p>
            <p class="exam-topbar-sub"><?php echo htmlspecialchars($_SESSION['student_name']); ?></p>
        </div>
        <div class="timer-box">
            <p id="timerDisplay" class="timer-display">--:--:--</p>
            <p class="timer-label">Time Remaining</p>
        </div>
        <button id="submitBtn" class="btn btn-danger" onclick="confirmSubmit()">
            <span class="icon">✅</span> Submit Exam
        </button>
    </header>

    <div class="dashboard-layout">
        <!-- QUESTION NAVIGATOR SIDEBAR -->
        <aside class="sidebar exam-nav-sidebar">
            <p class="nav-title">Question Navigator</p>
            <div class="q-nav-grid" id="qNavGrid">
                <?php foreach ($questions as $index => $q): ?>
                    <div class="q-dot" id="qdot-<?php echo $index; ?>" onclick="goToQuestion(<?php echo $index; ?>)"><?php echo $index + 1; ?></div>
                <?php endforeach; ?>
            </div>
            <div class="q-nav-legend">
                <div><span class="q-dot done" style="width:14px;height:14px;font-size:9px;display:inline-block;"></span> Answered</div>
                <div><span class="q-dot" style="width:14px;height:14px;font-size:9px;display:inline-block;"></span> Not answered</div>
            </div>
        </aside>

        <!-- MAIN EXAM AREA -->
        <main class="main-content">
            <div class="card" id="questionCard">
                <!-- Questions injected here by JS -->
            </div>
        </main>
    </div>

    <!-- HIDDEN FORM TO SUBMIT ANSWERS -->
    <form id="examSubmitForm" method="POST" action="submit_exam.php" style="display:none;">
        <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
        <input type="hidden" name="time_taken" id="timeTakenInput">
        <input type="hidden" name="answers_json" id="answersJsonInput">
    </form>

<script>
// ---------- EXAM DATA FROM PHP ----------
const questions = <?php echo json_encode($questions); ?>;
const totalSeconds = <?php echo $duration_seconds; ?>;
let remainingSeconds = totalSeconds;
let currentIndex = 0;
let answers = {}; // { questionId: 'A' | 'B' | 'C' | 'D' }

// ---------- RENDER A QUESTION ----------
function renderQuestion(index) {
    const q = questions[index];
    const selected = answers[q.id] || null;

    let html = `
        <div class="question-meta-row">
            <span class="badge badge-blue">Question ${index + 1} of ${questions.length}</span>
            <span class="exam-meta">Marks: ${q.marks}</span>
        </div>
        <p class="question-text-big">${escapeHtml(q.question_text)}</p>
        <div class="option-list">
            ${renderOption(q.id, 'A', q.option_a, selected)}
            ${renderOption(q.id, 'B', q.option_b, selected)}
            ${renderOption(q.id, 'C', q.option_c, selected)}
            ${renderOption(q.id, 'D', q.option_d, selected)}
        </div>
        <div class="exam-nav-buttons">
            <button class="btn btn-sm" onclick="prevQuestion()" ${index === 0 ? 'disabled' : ''}>← Previous</button>
            <button class="btn btn-sm btn-clear" onclick="clearAnswer(${q.id})">Clear Answer</button>
            <button class="btn btn-primary btn-sm" onclick="nextQuestion()" ${index === questions.length - 1 ? 'style="visibility:hidden"' : ''}>Next →</button>
        </div>
    `;
    document.getElementById('questionCard').innerHTML = html;
}

function renderOption(qid, letter, text, selected) {
    const isSelected = selected === letter;
    return `
        <div class="option-card-exam ${isSelected ? 'selected' : ''}" onclick="selectOption(${qid}, '${letter}')">
            <div class="option-radio-exam"></div>
            <span>${letter}. ${escapeHtml(text)}</span>
        </div>
    `;
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// ---------- OPTION SELECTION ----------
function selectOption(qid, letter) {
    answers[qid] = letter;
    updateNavDot(currentIndex);
    renderQuestion(currentIndex);
}

function clearAnswer(qid) {
    delete answers[qid];
    updateNavDot(currentIndex);
    renderQuestion(currentIndex);
}

// ---------- NAVIGATION ----------
function goToQuestion(index) {
    currentIndex = index;
    renderQuestion(currentIndex);
    highlightCurrentDot();
}

function nextQuestion() {
    if (currentIndex < questions.length - 1) {
        currentIndex++;
        renderQuestion(currentIndex);
        highlightCurrentDot();
    }
}

function prevQuestion() {
    if (currentIndex > 0) {
        currentIndex--;
        renderQuestion(currentIndex);
        highlightCurrentDot();
    }
}

function updateNavDot(index) {
    const dot = document.getElementById('qdot-' + index);
    const qid = questions[index].id;
    if (answers[qid]) {
        dot.classList.add('done');
    } else {
        dot.classList.remove('done');
    }
}

function highlightCurrentDot() {
    document.querySelectorAll('.q-dot').forEach(d => d.classList.remove('current'));
    document.getElementById('qdot-' + currentIndex).classList.add('current');
}

// ---------- TIMER ----------
function formatTime(seconds) {
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
}

function startTimer() {
    const timerEl = document.getElementById('timerDisplay');
    const interval = setInterval(() => {
        remainingSeconds--;
        timerEl.textContent = formatTime(remainingSeconds);

        if (remainingSeconds <= 60) {
            timerEl.classList.add('timer-warning');
        }

        if (remainingSeconds <= 0) {
            clearInterval(interval);
            submitExam(true); // auto-submit
        }
    }, 1000);
}

// ---------- SUBMIT ----------
function confirmSubmit() {
    const answeredCount = Object.keys(answers).length;
    const unanswered = questions.length - answeredCount;
    let msg = "Are you sure you want to submit the exam?";
    if (unanswered > 0) {
        msg = `You have ${unanswered} unanswered question(s). ` + msg;
    }
    if (confirm(msg)) {
        submitExam(false);
    }
}

function submitExam(isAutoSubmit) {
    const timeTaken = totalSeconds - remainingSeconds;
    document.getElementById('timeTakenInput').value = timeTaken;
    document.getElementById('answersJsonInput').value = JSON.stringify(answers);

    if (isAutoSubmit) {
        alert("Time's up! Your exam is being submitted automatically.");
    }

    document.getElementById('examSubmitForm').submit();
}

// ---------- ANTI-CHEAT: Warn on tab switch ----------
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        console.log('Tab switch detected at', new Date());
        // In a full implementation, this could be logged to the server
    }
});

// ---------- PREVENT ACCIDENTAL CLOSE ----------
window.addEventListener('beforeunload', function (e) {
    e.preventDefault();
    e.returnValue = '';
});

// ---------- INIT ----------
renderQuestion(0);
highlightCurrentDot();
startTimer();
</script>

</body>
</html>
