<?php
// ============================================
// ADMIN LOGIN PAGE
// ============================================
session_start();
require_once 'config/db.php';

// If already logged in, go to dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        // ---------- FIND ADMIN BY EMAIL ----------
        $stmt = $conn->prepare("SELECT id, name, password FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            // ---------- VERIFY PASSWORD ----------
            if (password_verify($password, $admin['password'])) {
                // Correct password - create session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];

                header("Location: admin/dashboard.php");
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No admin account found with this email.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - ExamPortal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="auth-page">
        <div class="auth-box">
            <div class="auth-icon admin-icon">
                <span class="icon">🛡️</span>
            </div>
            <h2>Admin Login</h2>
            <p class="auth-subtitle">Restricted access — admins only</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="admin-login.php">
                <div class="form-group">
                    <label>Admin Email</label>
                    <input type="email" name="email" placeholder="admin@examportal.com" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <div class="alert alert-error" style="background:#FEF2F2;margin-bottom:16px;">
                    <span class="icon">🔒</span> This login is for administrators only
                </div>
                <button type="submit" class="btn btn-danger btn-block"><span class="icon">🔑</span> Login as Admin</button>
            </form>

            <p class="auth-footer">Are you a student? <a href="student-login.php">Student Login</a></p>
            <p class="auth-footer"><a href="index.php"><span class="icon">←</span> Back to home</a></p>
        </div>
    </div>

</body>
</html>
