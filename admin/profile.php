<?php
// ============================================
// ADMIN PROFILE / SETTINGS PAGE
// ============================================
require_once '../config/session.php';
require_once '../config/db.php';
require_admin_login();

$page_title = "Profile";
$admin_id = $_SESSION['admin_id'];
$error = "";
$success = "";

// ---------- FETCH ADMIN INFO ----------
$stmt = $conn->prepare("SELECT name, email, created_at FROM admins WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

// ---------- UPDATE NAME ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name']) && !isset($_POST['current_password'])) {
    $new_name = trim($_POST['name']);
    if (empty($new_name)) {
        $error = "Name cannot be empty.";
    } else {
        $stmt = $conn->prepare("UPDATE admins SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $new_name, $admin_id);
        if ($stmt->execute()) {
            $_SESSION['admin_name'] = $new_name;
            $admin['name'] = $new_name;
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

    $stmt = $conn->prepare("SELECT password FROM admins WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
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
        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $admin_id);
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
        <div class="avatar profile-avatar-lg"><?php echo strtoupper(substr($admin['name'], 0, 2)); ?></div>
        <div>
            <p style="font-weight:600;font-size:15px;"><?php echo htmlspecialchars($admin['name']); ?></p>
            <p style="font-size:12px;color:var(--text-muted);">Administrator since <?php echo date("d M Y", strtotime($admin['created_at'])); ?></p>
        </div>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($admin['name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Email (cannot be changed)</label>
            <input type="email" value="<?php echo htmlspecialchars($admin['email']); ?>" disabled style="background:var(--bg-light);color:var(--text-muted);">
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
