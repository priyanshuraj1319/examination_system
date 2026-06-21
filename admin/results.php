<?php
// ============================================
// ADMIN - VIEW ALL RESULTS
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Results";

// ---------- FILTER BY EXAM ----------
$filter_exam = isset($_GET['exam']) ? (int) $_GET['exam'] : 0;

// ---------- FETCH EXAMS FOR DROPDOWN ----------
$exams_list = $conn->query("SELECT id, title FROM exams ORDER BY created_at DESC");

// ---------- FETCH RESULTS ----------
if ($filter_exam > 0) {
    $stmt = $conn->prepare("
        SELECT r.id, r.marks_obtained, r.total_marks, r.correct_count, r.wrong_count, r.skipped_count,
               r.time_taken, r.status, r.submitted_at, s.name AS student_name, s.roll_number, e.title AS exam_title
        FROM results r
        JOIN students s ON r.student_id = s.id
        JOIN exams e ON r.exam_id = e.id
        WHERE r.exam_id = ?
        ORDER BY r.submitted_at DESC
    ");
    $stmt->bind_param("i", $filter_exam);
    $stmt->execute();
    $results = $stmt->get_result();
} else {
    $results = $conn->query("
        SELECT r.id, r.marks_obtained, r.total_marks, r.correct_count, r.wrong_count, r.skipped_count,
               r.time_taken, r.status, r.submitted_at, s.name AS student_name, s.roll_number, e.title AS exam_title
        FROM results r
        JOIN students s ON r.student_id = s.id
        JOIN exams e ON r.exam_id = e.id
        ORDER BY r.submitted_at DESC
    ");
}

include '_header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>All Student Results</h3>
        <form method="GET" class="filter-form">
            <select name="exam" onchange="this.form.submit()">
                <option value="0">All Exams</option>
                <?php while ($ex = $exams_list->fetch_assoc()): ?>
                    <option value="<?php echo $ex['id']; ?>" <?php echo $filter_exam == $ex['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($ex['title']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>

    <?php if ($results->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Student</th><th>Roll No.</th><th>Exam</th><th>Score</th>
                    <th>Correct</th><th>Wrong</th><th>Skipped</th><th>Time Taken</th>
                    <th>Status</th><th>Submitted</th><th></th>
                </tr>
            </thead>
            <tbody>
                <?php while ($r = $results->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['student_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['roll_number']); ?></td>
                    <td><?php echo htmlspecialchars($r['exam_title']); ?></td>
                    <td><b><?php echo $r['marks_obtained']; ?>/<?php echo $r['total_marks']; ?></b></td>
                    <td><span class="badge badge-green"><?php echo $r['correct_count']; ?></span></td>
                    <td><span class="badge badge-red"><?php echo $r['wrong_count']; ?></span></td>
                    <td><span class="badge badge-amber"><?php echo $r['skipped_count']; ?></span></td>
                    <td><?php echo gmdate("i\m s\s", $r['time_taken']); ?></td>
                    <td>
                        <?php if ($r['status'] === 'pass'): ?>
                            <span class="badge badge-green">✅ Pass</span>
                        <?php else: ?>
                            <span class="badge badge-red">❌ Fail</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date("d M, h:i A", strtotime($r['submitted_at'])); ?></td>
                    <td><a href="result-detail.php?result_id=<?php echo $r['id']; ?>" class="btn btn-sm">View</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-text">No results yet. Students haven't attempted any exams.</p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
