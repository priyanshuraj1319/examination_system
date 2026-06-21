<?php
// ============================================
// STUDENT REGISTRATION PAGE
// ============================================
session_start();
require_once 'config/db.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $roll_number = trim($_POST['roll_number']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // ---------- VALIDATION ----------
    if (empty($name) || empty($roll_number) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // ---------- CHECK IF EMAIL OR ROLL NUMBER ALREADY EXISTS ----------
        $stmt = $conn->prepare("SELECT id FROM students WHERE email = ? OR roll_number = ?");
        $stmt->bind_param("ss", $email, $roll_number);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email or Roll Number already registered.";
        } else {
            // ---------- HASH PASSWORD & INSERT ----------
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO students (name, roll_number, email, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $roll_number, $email, $hashed_password);

            if ($stmt->execute()) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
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
    <title>Student Register - ExamPortal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="auth-page">
        <div class="auth-box">
            <div class="auth-icon student-icon">
                <span class="icon">👤</span>
            </div>
            <h2>Student Registration</h2>
            <p class="auth-subtitle">Create your account to start taking exams</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><span class="icon">⚠️</span> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><span class="icon">✅</span> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="student-register.php">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" placeholder="Enter your full name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Roll Number</label>
                    <input type="text" name="roll_number" placeholder="e.g. 2021CS0042" required value="<?php echo isset($_POST['roll_number']) ? htmlspecialchars($_POST['roll_number']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="you@example.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="At least 6 characters" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Re-enter password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><span class="icon">👤</span> Create Account</button>
            </form>

            <p class="auth-footer">Already have an account? <a href="student-login.php">Login here</a></p>
            <p class="auth-footer"><a href="index.php"><span class="icon">←</span> Back to home</a></p>
        </div>
    </div>

</body>
</html>
