<?php
// ============================================
// SUBMIT EXAM - Process answers, calculate score, save result
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: exams.php");
    exit();
}

$exam_id = (int) $_POST['exam_id'];
$time_taken = (int) $_POST['time_taken'];
$answers_json = $_POST['answers_json'];
$answers = json_decode($answers_json, true);

if (!is_array($answers)) {
    $answers = [];
}

// ---------- SAFETY CHECK: Already attempted? ----------
$stmt = $conn->prepare("SELECT id FROM results WHERE student_id = ? AND exam_id = ?");
$stmt->bind_param("ii", $student_id, $exam_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    header("Location: results.php");
    exit();
}

// ---------- FETCH ALL QUESTIONS FOR THIS EXAM (with correct answers) ----------
$stmt = $conn->prepare("
    SELECT q.id, q.correct_option, q.marks
    FROM exam_questions eq
    JOIN questions q ON eq.question_id = q.id
    WHERE eq.exam_id = ?
");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$questions_result = $stmt->get_result();

$correct_count = 0;
$wrong_count = 0;
$skipped_count = 0;
$marks_obtained = 0;
$total_marks = 0;
$answer_records = []; // To insert into student_answers after we have result_id

while ($q = $questions_result->fetch_assoc()) {
    $qid = $q['id'];
    $correct_option = $q['correct_option'];
    $marks = $q['marks'];
    $total_marks += $marks;

    $selected = isset($answers[$qid]) ? $answers[$qid] : null;

    if ($selected === null) {
        $skipped_count++;
        $answer_records[] = ['question_id' => $qid, 'selected' => 'None', 'is_correct' => 0];
    } elseif ($selected === $correct_option) {
        $correct_count++;
        $marks_obtained += $marks;
        $answer_records[] = ['question_id' => $qid, 'selected' => $selected, 'is_correct' => 1];
    } else {
        $wrong_count++;
        $answer_records[] = ['question_id' => $qid, 'selected' => $selected, 'is_correct' => 0];
    }
}

// ---------- DETERMINE PASS/FAIL ----------
$stmt = $conn->prepare("SELECT pass_marks FROM exams WHERE id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$pass_marks = $stmt->get_result()->fetch_assoc()['pass_marks'];

$status = ($marks_obtained >= $pass_marks) ? 'pass' : 'fail';

// ---------- INSERT RESULT ----------
$stmt = $conn->prepare("
    INSERT INTO results (student_id, exam_id, marks_obtained, total_marks, correct_count, wrong_count, skipped_count, time_taken, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "iiiiiiiis",
    $student_id, $exam_id, $marks_obtained, $total_marks,
    $correct_count, $wrong_count, $skipped_count, $time_taken, $status
);
$stmt->execute();
$result_id = $conn->insert_id;

// ---------- INSERT PER-QUESTION ANSWER RECORDS ----------
$ans_stmt = $conn->prepare("
    INSERT INTO student_answers (result_id, question_id, selected_option, is_correct)
    VALUES (?, ?, ?, ?)
");
foreach ($answer_records as $rec) {
    $ans_stmt->bind_param("iisi", $result_id, $rec['question_id'], $rec['selected'], $rec['is_correct']);
    $ans_stmt->execute();
}

// ---------- REDIRECT TO RESULT VIEW ----------
header("Location: result-detail.php?result_id=" . $result_id);
exit();
?>
