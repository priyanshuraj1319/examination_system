<?php
// ============================================
// STUDENT LOGIN PAGE
// ============================================
session_start();
require_once 'config/db.php';

// If already logged in, go to dashboard
if (isset($_SESSION['student_id'])) {
    header("Location: student/dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input']); // email or roll number
    $password = $_POST['password'];

    if (empty($login_input) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        // ---------- FIND STUDENT BY EMAIL OR ROLL NUMBER ----------
        $stmt = $conn->prepare("SELECT id, name, password FROM students WHERE email = ? OR roll_number = ?");
        $stmt->bind_param("ss", $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $student = $result->fetch_assoc();

            // ---------- VERIFY PASSWORD ----------
            if (password_verify($password, $student['password'])) {
                // Correct password - create session
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];

                header("Location: student/dashboard.php");
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with this email/roll number.";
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
    <title>Student Login - ExamPortal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="auth-page">
        <div class="auth-box">
            <div class="auth-icon student-icon">
                <span class="icon">👤</span>
            </div>
            <h2>Student Login</h2>
            <p class="auth-subtitle">Welcome back — enter your details</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="student-login.php">
                <div class="form-group">
                    <label>Roll Number or Email</label>
                    <input type="text" name="login_input" placeholder="2021CS0042 or you@example.com" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><span class="icon">🔑</span> Login</button>
            </form>

            <p class="auth-footer">Don't have an account? <a href="student-register.php">Register here</a></p>
            <p class="auth-footer"><a href="index.php"><span class="icon">←</span> Back to home</a></p>
        </div>
    </div>

</body>
</html>
