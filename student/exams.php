<?php
// ============================================
// STUDENT - MY EXAMS PAGE
// Shows all exams: available, upcoming, and already attempted
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "My Exams";
$student_id = $_SESSION['student_id'];

// ---------- ACTIVE EXAMS (not yet attempted) ----------
$stmt = $conn->prepare("
    SELECT e.id, e.title, e.duration_minutes, e.total_marks, e.start_datetime, s.subject_name
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    WHERE e.status = 'active'
    AND e.id NOT IN (SELECT exam_id FROM results WHERE student_id = ?)
    ORDER BY e.start_datetime ASC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$active_exams = $stmt->get_result();

// ---------- UPCOMING EXAMS (not yet attempted) ----------
$stmt = $conn->prepare("
    SELECT e.id, e.title, e.duration_minutes, e.total_marks, e.start_datetime, s.subject_name
    FROM exams e
    JOIN subjects s ON e.subject_id = s.id
    WHERE e.status = 'upcoming'
    AND e.id NOT IN (SELECT exam_id FROM results WHERE student_id = ?)
    ORDER BY e.start_datetime ASC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$upcoming_exams = $stmt->get_result();

// ---------- ALREADY ATTEMPTED EXAMS ----------
$stmt = $conn->prepare("
    SELECT e.id, e.title, s.subject_name, r.marks_obtained, r.total_marks, r.status, r.submitted_at
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN subjects s ON e.subject_id = s.id
    WHERE r.student_id = ?
    ORDER BY r.submitted_at DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$attempted_exams = $stmt->get_result();

include '_header.php';
?>

<!-- ACTIVE EXAMS -->
<div class="card">
    <div class="card-header">
        <h3><span class="icon">🟢</span> Active Exams — Ready to Attempt</h3>
    </div>

    <?php if ($active_exams->num_rows > 0): ?>
        <?php while ($exam = $active_exams->fetch_assoc()): ?>
        <div class="exam-list-item">
            <div>
                <p class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></p>
                <p class="exam-meta">
                    <span class="icon">📘</span> <?php echo htmlspecialchars($exam['subject_name']); ?>
                    &nbsp;|&nbsp; <span class="icon">⏰</span> <?php echo $exam['duration_minutes']; ?> min
                    &nbsp;|&nbsp; <span class="icon">📊</span> <?php echo $exam['total_marks']; ?> marks
                </p>
            </div>
            <a href="instructions.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-primary btn-sm">
                Start Exam
            </a>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="empty-text">No active exams right now.</p>
    <?php endif; ?>
</div>

<!-- UPCOMING EXAMS -->
<div class="card">
    <div class="card-header">
        <h3><span class="icon">🟡</span> Upcoming Exams</h3>
    </div>

    <?php if ($upcoming_exams->num_rows > 0): ?>
        <?php while ($exam = $upcoming_exams->fetch_assoc()): ?>
        <div class="exam-list-item">
            <div>
                <p class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></p>
                <p class="exam-meta">
                    <span class="icon">📘</span> <?php echo htmlspecialchars($exam['subject_name']); ?>
                    &nbsp;|&nbsp; <span class="icon">⏰</span> <?php echo $exam['duration_minutes']; ?> min
                    &nbsp;|&nbsp; <span class="icon">📅</span> <?php echo date("d M Y, h:i A", strtotime($exam['start_datetime'])); ?>
                </p>
            </div>
            <button class="btn btn-sm" disabled>Not Started Yet</button>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="empty-text">No upcoming exams scheduled.</p>
    <?php endif; ?>
</div>

<!-- ATTEMPTED EXAMS -->
<div class="card">
    <div class="card-header">
        <h3><span class="icon">✅</span> Already Attempted</h3>
    </div>

    <?php if ($attempted_exams->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr><th>Exam</th><th>Subject</th><th>Score</th><th>Status</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
                <?php while ($a = $attempted_exams->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['title']); ?></td>
                    <td><?php echo htmlspecialchars($a['subject_name']); ?></td>
                    <td><b><?php echo $a['marks_obtained']; ?>/<?php echo $a['total_marks']; ?></b></td>
                    <td>
                        <?php if ($a['status'] === 'pass'): ?>
                            <span class="badge badge-green">✅ Pass</span>
                        <?php else: ?>
                            <span class="badge badge-red">❌ Fail</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date("d M Y", strtotime($a['submitted_at'])); ?></td>
                    <td><a href="results.php" class="btn btn-sm">View Details</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-text">You haven't attempted any exams yet.</p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
