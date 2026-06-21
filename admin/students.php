<?php
// ============================================
// ADMIN - MANAGE STUDENTS PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Students";
$error = "";
$success = "";

// ---------- DELETE STUDENT ----------
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success = "Student removed successfully!";
    } else {
        $error = "Failed to delete student.";
    }
}

// ---------- SEARCH ----------
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ---------- FETCH STUDENTS (with exam stats) ----------
if (!empty($search)) {
    $search_param = "%$search%";
    $stmt = $conn->prepare("
        SELECT s.id, s.name, s.roll_number, s.email, s.created_at,
               (SELECT COUNT(*) FROM results r WHERE r.student_id = s.id) AS exams_taken,
               (SELECT AVG((marks_obtained/total_marks)*100) FROM results r WHERE r.student_id = s.id) AS avg_score
        FROM students s
        WHERE s.name LIKE ? OR s.roll_number LIKE ? OR s.email LIKE ?
        ORDER BY s.created_at DESC
    ");
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $students = $stmt->get_result();
} else {
    $students = $conn->query("
        SELECT s.id, s.name, s.roll_number, s.email, s.created_at,
               (SELECT COUNT(*) FROM results r WHERE r.student_id = s.id) AS exams_taken,
               (SELECT AVG((marks_obtained/total_marks)*100) FROM results r WHERE r.student_id = s.id) AS avg_score
        FROM students s
        ORDER BY s.created_at DESC
    ");
}

// ---------- TOTAL COUNT FOR STAT CARD ----------
$total_students = $conn->query("SELECT COUNT(*) AS cnt FROM students")->fetch_assoc()['cnt'];

include '_header.php';
?>

<div class="stats-grid stats-grid-3">
    <div class="stat-card">
        <div class="stat-num blue"><?php echo $total_students; ?></div>
        <div class="stat-lbl">Total Registered Students</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>All Students</h3>
        <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Search by name, roll no, email..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
            <button type="submit" class="btn btn-sm">Search</button>
        </form>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="icon">✅</span> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($students->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr><th>Name</th><th>Roll No.</th><th>Email</th><th>Exams Taken</th><th>Avg Score</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php while ($s = $students->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="student-name-cell">
                            <div class="avatar avatar-sm"><?php echo strtoupper(substr($s['name'], 0, 2)); ?></div>
                            <?php echo htmlspecialchars($s['name']); ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($s['roll_number']); ?></td>
                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                    <td><span class="badge badge-blue"><?php echo $s['exams_taken']; ?> exams</span></td>
                    <td>
                        <?php if ($s['avg_score'] !== null): ?>
                            <?php echo round($s['avg_score']); ?>%
                        <?php else: ?>
                            <span style="color:var(--text-muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date("d M Y", strtotime($s['created_at'])); ?></td>
                    <td>
                        <a href="?delete=<?php echo $s['id']; ?>" class="btn btn-sm btn-danger-outline" onclick="return confirm('Remove this student? Their results will also be deleted.');">
                            <span class="icon">🗑️</span>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-text">
            <?php echo !empty($search) ? "No students found matching '" . htmlspecialchars($search) . "'." : "No students registered yet."; ?>
        </p>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
