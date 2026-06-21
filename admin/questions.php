<?php
// ============================================
// MANAGE QUESTIONS PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Manage Questions";
$error = "";
$success = "";

// ---------- ADD NEW QUESTION ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question_text'])) {
    $subject_id = (int) $_POST['subject_id'];
    $question_text = trim($_POST['question_text']);
    $option_a = trim($_POST['option_a']);
    $option_b = trim($_POST['option_b']);
    $option_c = trim($_POST['option_c']);
    $option_d = trim($_POST['option_d']);
    $correct_option = $_POST['correct_option'];
    $marks = (int) $_POST['marks'];

    if (empty($question_text) || empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d)) {
        $error = "All fields are required.";
    } elseif ($subject_id <= 0) {
        $error = "Please select a subject.";
    } elseif ($marks <= 0) {
        $error = "Marks must be greater than 0.";
    } else {
        $stmt = $conn->prepare("INSERT INTO questions (subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssi", $subject_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_option, $marks);

        if ($stmt->execute()) {
            $success = "Question added successfully!";
        } else {
            $error = "Failed to add question.";
        }
    }
}

// ---------- DELETE QUESTION ----------
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success = "Question deleted successfully!";
    } else {
        $error = "Cannot delete — this question may be linked to an exam.";
    }
}

// ---------- FILTER BY SUBJECT ----------
$filter_subject = isset($_GET['subject']) ? (int) $_GET['subject'] : 0;

// ---------- FETCH SUBJECTS FOR DROPDOWN ----------
$subjects_list = $conn->query("SELECT id, subject_name FROM subjects ORDER BY subject_name");

// ---------- FETCH QUESTIONS (with optional filter) ----------
if ($filter_subject > 0) {
    $stmt = $conn->prepare("
        SELECT q.id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.marks, s.subject_name
        FROM questions q
        JOIN subjects s ON q.subject_id = s.id
        WHERE q.subject_id = ?
        ORDER BY q.created_at DESC
    ");
    $stmt->bind_param("i", $filter_subject);
    $stmt->execute();
    $questions = $stmt->get_result();
} else {
    $questions = $conn->query("
        SELECT q.id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.marks, s.subject_name
        FROM questions q
        JOIN subjects s ON q.subject_id = s.id
        ORDER BY q.created_at DESC
    ");
}

include '_header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>Add New Question</h3>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="icon">✅</span> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Subject</label>
                <select name="subject_id" required>
                    <option value="">-- Select Subject --</option>
                    <?php
                    $subjects_list->data_seek(0);
                    while ($subj = $subjects_list->fetch_assoc()):
                    ?>
                        <option value="<?php echo $subj['id']; ?>"><?php echo htmlspecialchars($subj['subject_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Marks</label>
                <input type="number" name="marks" value="5" min="1" required>
            </div>
        </div>

        <div class="form-group">
            <label>Question</label>
            <textarea name="question_text" rows="2" placeholder="Type your question here..." required></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Option A</label>
                <input type="text" name="option_a" required>
            </div>
            <div class="form-group">
                <label>Option B</label>
                <input type="text" name="option_b" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Option C</label>
                <input type="text" name="option_c" required>
            </div>
            <div class="form-group">
                <label>Option D</label>
                <input type="text" name="option_d" required>
            </div>
        </div>

        <div class="form-group">
            <label>Correct Answer</label>
            <select name="correct_option" required>
                <option value="A">Option A</option>
                <option value="B">Option B</option>
                <option value="C">Option C</option>
                <option value="D">Option D</option>
            </select>
        </div>

        <button type="submit" name="add_question" class="btn btn-primary btn-sm">
            <span class="icon">➕</span> Add Question
        </button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3>All Questions</h3>
        <form method="GET" class="filter-form">
            <select name="subject" onchange="this.form.submit()">
                <option value="0">All Subjects</option>
                <?php
                $subjects_list->data_seek(0);
                while ($subj = $subjects_list->fetch_assoc()):
                ?>
                    <option value="<?php echo $subj['id']; ?>" <?php echo $filter_subject == $subj['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($subj['subject_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>

    <?php if ($questions->num_rows > 0): ?>
        <?php $i = 1; while ($q = $questions->fetch_assoc()): ?>
        <div class="question-card">
            <div class="question-card-head">
                <span class="badge badge-blue"><?php echo htmlspecialchars($q['subject_name']); ?></span>
                <span class="badge badge-amber"><?php echo $q['marks']; ?> marks</span>
                <a href="?delete=<?php echo $q['id']; ?>" class="btn btn-sm btn-danger-outline" style="margin-left:auto" onclick="return confirm('Delete this question?');">
                    <span class="icon">🗑️</span>
                </a>
            </div>
            <p class="question-text"><b>Q<?php echo $i++; ?>.</b> <?php echo htmlspecialchars($q['question_text']); ?></p>
            <div class="options-grid">
                <div class="option-item <?php echo $q['correct_option'] === 'A' ? 'correct' : ''; ?>">A. <?php echo htmlspecialchars($q['option_a']); ?></div>
                <div class="option-item <?php echo $q['correct_option'] === 'B' ? 'correct' : ''; ?>">B. <?php echo htmlspecialchars($q['option_b']); ?></div>
                <div class="option-item <?php echo $q['correct_option'] === 'C' ? 'correct' : ''; ?>">C. <?php echo htmlspecialchars($q['option_c']); ?></div>
                <div class="option-item <?php echo $q['correct_option'] === 'D' ? 'correct' : ''; ?>">D. <?php echo htmlspecialchars($q['option_d']); ?></div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="empty-text">No questions found. Add your first question above.</p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
