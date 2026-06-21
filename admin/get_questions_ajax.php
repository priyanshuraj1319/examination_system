<?php
// ============================================
// AJAX: GET QUESTIONS BY SUBJECT
// Called from exams.php via fetch() to load
// checkboxes when admin selects a subject
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

header('Content-Type: application/json');

$subject_id = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;

if ($subject_id <= 0) {
    echo json_encode([]);
    exit();
}

$stmt = $conn->prepare("SELECT id, question_text, marks FROM questions WHERE subject_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$result = $stmt->get_result();

$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[] = [
        'id' => $row['id'],
        'question_text' => htmlspecialchars($row['question_text']),
        'marks' => $row['marks']
    ];
}

echo json_encode($questions);
?>
