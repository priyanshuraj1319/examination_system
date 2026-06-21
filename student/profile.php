<?php
// ============================================
// STUDENT PROFILE PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_student_login();

$page_title = "Profile";
$student_id = $_SESSION['student_id'];
$error = "";
$success = "";

// ---------- FETCH STUDENT INFO ----------
$stmt = $conn->prepare("SELECT name, roll_number, email, created_at FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// ---------- UPDATE NAME ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name']) && !isset($_POST['current_password'])) {
    $new_name = trim($_POST['name']);
    if (empty($new_name)) {
        $error = "Name cannot be empty.";
    } else {
        $stmt = $conn->prepare("UPDATE students SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_name, $student_id);
        if ($stmt->execute()) {
            $_SESSION['student_name'] = $new_name;
            $student['name'] = $new_name;
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile.";
        }
    }
}

// ---------- CHANGE PASSWORD ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['current_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!password_verify($current_password, $row['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE students SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $student_id);
        if ($stmt->execute()) {
            $success = "Password changed successfully!";
        } else {
            $error = "Failed to change password.";
        }
    }
}

include '_header.php';
?>

<div class="card" style="max-width:500px;">
    <div class="card-header">
        <h3><span class="icon">👤</span> Profile Information</h3>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="icon">✅</span> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="profile-avatar-row">
        <div class="avatar profile-avatar-lg"><?php echo strtoupper(substr($student['name'], 0, 2)); ?></div>
        <div>
            <p style="font-weight:600;font-size:15px;"><?php echo htmlspecialchars($student['name']); ?></p>
            <p style="font-size:12px;color:var(--text-muted);">Roll No: <?php echo htmlspecialchars($student['roll_number']); ?></p>
        </div>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Roll Number (cannot be changed)</label>
            <input type="text" value="<?php echo htmlspecialchars($student['roll_number']); ?>" disabled style="background:var(--bg-light);color:var(--text-muted);">
        </div>
        <div class="form-group">
            <label>Email (cannot be changed)</label>
            <input type="email" value="<?php echo htmlspecialchars($student['email']); ?>" disabled style="background:var(--bg-light);color:var(--text-muted);">
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary btn-sm">Save Changes</button>
    </form>
</div>

<div class="card" style="max-width:500px;">
    <div class="card-header">
        <h3><span class="icon">🔒</span> Change Password</h3>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" required>
        </div>
        <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="At least 6 characters" required>
        </div>
        <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required>
        </div>
        <button type="submit" name="change_password" class="btn btn-danger btn-sm">Update Password</button>
    </form>
</div>

<?php include '_footer.php'; ?>
