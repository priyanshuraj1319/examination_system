<?php
// ============================================
// MANAGE SUBJECTS PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Manage Subjects";
$error = "";
$success = "";

// ---------- ADD NEW SUBJECT ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject_name']) && !isset($_POST['subject_id'])) {
    $subject_name = trim($_POST['subject_name']);

    if (empty($subject_name)) {
        $error = "Subject name cannot be empty.";
    } else {
        // Check duplicate
        $check = $conn->prepare("SELECT id FROM subjects WHERE subject_name = ?");
        $check->bind_param("s", $subject_name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "This subject already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO subjects (subject_name) VALUES (?)");
            $stmt->bind_param("s", $subject_name);
            if ($stmt->execute()) {
                $success = "Subject added successfully!";
            } else {
                $error = "Failed to add subject.";
            }
        }
    }
}

// ---------- DELETE SUBJECT ----------
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success = "Subject deleted successfully!";
    } else {
        $error = "Cannot delete — this subject may be linked to questions or exams.";
    }
}

// ---------- EDIT SUBJECT ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject_id'])) {
    $edit_id = (int) $_POST['subject_id'];
    $new_name = trim($_POST['subject_name']);

    if (empty($new_name)) {
        $error = "Subject name cannot be empty.";
    } else {
        $stmt = $conn->prepare("UPDATE subjects SET subject_name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_name, $edit_id);
        if ($stmt->execute()) {
            $success = "Subject updated successfully!";
        } else {
            $error = "Failed to update subject.";
        }
    }
}

// ---------- FETCH ALL SUBJECTS (with question count) ----------
$subjects = $conn->query("
    SELECT s.id, s.subject_name, s.created_at,
           (SELECT COUNT(*) FROM questions q WHERE q.subject_id = s.id) AS question_count
    FROM subjects s
    ORDER BY s.created_at DESC
");

include '_header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>Add New Subject</h3>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="icon">✅</span> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" class="inline-form">
        <input type="text" name="subject_name" placeholder="e.g. Computer Science" required>
        <button type="submit" name="add_subject" class="btn btn-primary btn-sm"><span class="icon">➕</span> Add Subject</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3>All Subjects</h3>
    </div>

    <?php if ($subjects->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr><th>#</th><th>Subject Name</th><th>Questions</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($subj = $subjects->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td id="name-<?php echo $subj['id']; ?>"><?php echo htmlspecialchars($subj['subject_name']); ?></td>
                    <td><span class="badge badge-blue"><?php echo $subj['question_count']; ?> questions</span></td>
                    <td>
                        <button class="btn btn-sm" onclick="openEditModal(<?php echo $subj['id']; ?>, '<?php echo htmlspecialchars($subj['subject_name'], ENT_QUOTES); ?>')">
                            <span class="icon">✏️</span>
                        </button>
                        <a href="?delete=<?php echo $subj['id']; ?>" class="btn btn-sm btn-danger-outline" onclick="return confirm('Delete this subject? This cannot be undone.');">
                            <span class="icon">🗑️</span>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty-text">No subjects added yet. Add your first subject above.</p>
    <?php endif; ?>
</div>

<!-- EDIT MODAL -->
<div id="editModal" class="modal-overlay" style="display:none;">
    <div class="modal-box">
        <h3>Edit Subject</h3>
        <form method="POST">
            <input type="hidden" name="subject_id" id="edit_subject_id">
            <div class="form-group">
                <label>Subject Name</label>
                <input type="text" name="subject_name" id="edit_subject_name" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-sm" onclick="closeEditModal()">Cancel</button>
                <button type="submit" name="edit_subject" class="btn btn-primary btn-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name) {
    document.getElementById('edit_subject_id').value = id;
    document.getElementById('edit_subject_name').value = name;
    document.getElementById('editModal').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}
</script>

<?php include '_footer.php'; ?>
