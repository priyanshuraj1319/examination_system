<?php
// ============================================
// MANAGE EXAMS PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Manage Exams";
$error = "";
$success = "";

// ---------- CREATE NEW EXAM ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title']) && isset($_POST['questions'])) {
    $title = trim($_POST['title']);
    $subject_id = (int) $_POST['subject_id'];
    $duration = (int) $_POST['duration_minutes'];
    $pass_marks = (int) $_POST['pass_marks'];
    $start_datetime = $_POST['start_datetime'];
    $selected_questions = isset($_POST['questions']) ? $_POST['questions'] : [];

    if (empty($title) || $subject_id <= 0 || $duration <= 0 || empty($start_datetime)) {
        $error = "Please fill in all required fields.";
    } elseif (empty($selected_questions)) {
        $error = "Please select at least one question for this exam.";
    } else {
        // ---------- CALCULATE TOTAL MARKS FROM SELECTED QUESTIONS ----------
        $ids_placeholder = implode(',', array_fill(0, count($selected_questions), '?'));
        $types = str_repeat('i', count($selected_questions));

        $stmt = $conn->prepare("SELECT SUM(marks) AS total FROM questions WHERE id IN ($ids_placeholder)");
        $stmt->bind_param($types, ...$selected_questions);
        $stmt->execute();
        $total_marks = $stmt->get_result()->fetch_assoc()['total'];

        if ($pass_marks > $total_marks) {
            $error = "Pass marks cannot be greater than total marks ($total_marks).";
        } else {
            // ---------- INSERT EXAM ----------
            $stmt = $conn->prepare("INSERT INTO exams (title, subject_id, duration_minutes, total_marks, pass_marks, start_datetime, status) VALUES (?, ?, ?, ?, ?, ?, 'upcoming')");
            $stmt->bind_param("siiiis", $title, $subject_id, $duration, $total_marks, $pass_marks, $start_datetime);

            if ($stmt->execute()) {
                $new_exam_id = $conn->insert_id;

                // ---------- LINK SELECTED QUESTIONS TO THIS EXAM ----------
                $link_stmt = $conn->prepare("INSERT INTO exam_questions (exam_id, question_id) VALUES (?, ?)");
                foreach ($selected_questions as $qid) {
                    $qid = (int) $qid;
                    $link_stmt->bind_param("ii", $new_exam_id, $qid);
                    $link_stmt->execute();
                }

                $success = "Exam '$title' created successfully with " . count($selected_questions) . " questions (Total: $total_marks marks)!";
            } else {
                $error = "Failed to create exam.";
            }
        }
    }
}

// ---------- DELETE EXAM ----------
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM exams WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success = "Exam deleted successfully!";
    } else {
        $error = "Failed to delete exam.";
    }
}

// ---------- CHANGE EXAM STATUS ----------
if (isset($_GET['set_status']) && isset($_GET['exam_id'])) {
    $new_status = $_GET['set_status'];
    $exam_id = (int) $_GET['exam_id'];
    if (in_array($new_status, ['upcoming', 'active', 'ended'])) {
        $stmt = $conn->prepare("UPDATE exams SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $exam_id);
        $stmt->execute();
        $success = "Exam status updated!";
    }
}

// ---------- FETCH SUBJECTS FOR DROPDOWN ----------
$subjects_list = $conn->query("SELECT id, subject_name FROM subjects ORDER BY subject_name");

// ---------- FETCH ALL EXAMS ----------
$exams = $conn->query("
    SELECT e.id, e.title, e.duration_minutes, e.total_marks, e.pass_marks, e.start_datetime, e.status, s.subject_name,
           (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS question_count,
           (SELECT COUNT(*) FROM results r WHERE r.exam_id = e.id) AS attempt_count
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    ORDER BY e.created_at DESC
");

include '_header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>Create New Exam</h3>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="icon">✅</span> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" id="examForm">
        <div class="form-row">
            <div class="form-group">
                <label>Exam Title</label>
                <input type="text" name="title" placeholder="e.g. Mid Term Examination" required>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <select name="subject_id" id="subjectSelect" onchange="loadQuestions(this.value)" required>
                    <option value="">-- Select Subject --</option>
                    <?php
                    $subjects_list->data_seek(0);
                    while ($subj = $subjects_list->fetch_assoc()):
                    ?>
                        <option value="<?php echo $subj['id']; ?>"><?php echo htmlspecialchars($subj['subject_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Duration (minutes)</label>
                <input type="number" name="duration_minutes" value="60" min="1" required>
            </div>
            <div class="form-group">
                <label>Pass Marks</label>
                <input type="number" name="pass_marks" value="40" min="0" required>
            </div>
        </div>

        <div class="form-group">
            <label>Start Date & Time</label>
            <input type="datetime-local" name="start_datetime" required>
        </div>

        <div class="form-group">
            <label>Select Questions for this Exam</label>
            <div id="questionPicker" class="question-picker">
                <p class="empty-text">Select a subject first to see its questions.</p>
            </div>
        </div>

        <button type="submit" name="create_exam" class="btn btn-primary btn-sm">
            <span class="icon">➕</span> Create Exam
        </button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3>All Exams</h3>
    </div>

    <?php if ($exams->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr><th>Exam</th><th>Subject</th><th>Duration</th><th>Marks</th><th>Questions</th><th>Attempts</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php while ($exam = $exams->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($exam['title']); ?></td>
                    <td><?php echo htmlspecialchars($exam['subject_name']); ?></td>
                    <td><?php echo $exam['duration_minutes']; ?> min</td>
                    <td><?php echo $exam['total_marks']; ?></td>
                    <td><?php echo $exam['question_count']; ?></td>
                    <td><?php echo $exam['attempt_count']; ?></td>
                    <td>
                        <select onchange="changeStatus(<?php echo $exam['id']; ?>, this.value)" class="status-select status-<?php echo $exam['status']; ?>">
                            <option value="upcoming" <?php echo $exam['status'] === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="active" <?php echo $exam['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="ended" <?php echo $exam['status'] === 'ended' ? 'selected' : ''; ?>>Ended</option>
                        </select>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $exam['id']; ?>" class="btn btn-sm btn-danger-outline" onclick="return confirm('Delete this exam? All results linked to it will also be deleted.');">
                            <span class="icon">🗑️</span>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-text">No exams created yet.</p>
    <?php endif; ?>
</div>

<script>
// Fetch questions for selected subject via AJAX and show as checkboxes
function loadQuestions(subjectId) {
    const picker = document.getElementById('questionPicker');
    if (!subjectId) {
        picker.innerHTML = '<p class="empty-text">Select a subject first to see its questions.</p>';
        return;
    }
    picker.innerHTML = '<p class="empty-text">Loading questions...</p>';

    fetch('get_questions_ajax.php?subject_id=' + subjectId)
        .then(response => response.json())
        .then(data => {
            if (data.length === 0) {
                picker.innerHTML = '<p class="empty-text">No questions found for this subject. <a href="questions.php">Add questions first</a>.</p>';
                return;
            }
            let html = '';
            data.forEach(q => {
                html += `<label class="question-check-item">
                    <input type="checkbox" name="questions[]" value="${q.id}">
                    <span>${q.question_text} <span class="badge badge-amber">${q.marks} marks</span></span>
                </label>`;
            });
            picker.innerHTML = html;
        })
        .catch(err => {
            picker.innerHTML = '<p class="empty-text">Error loading questions.</p>';
        });
}

// Change exam status via link click (GET request)
function changeStatus(examId, newStatus) {
    window.location.href = 'exams.php?set_status=' + newStatus + '&exam_id=' + examId;
}
</script>

<?php include '_footer.php'; ?>
