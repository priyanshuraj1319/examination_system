<?php
// ============================================
// TEMPORARY DEBUG FILE - DELETE AFTER USE
// ============================================
require_once 'config/db.php';

echo "<h3>Password Debug Tool</h3>";

echo "<h4>Admin Check</h4>";
$result = $conn->query("SELECT email, password FROM admins WHERE email = 'admin@examportal.com'");
$row = $result->fetch_assoc();
if ($row) {
    echo "Stored Hash: " . $row['password'] . "<br>";
    echo password_verify("admin123", $row['password']) ? "<b style='color:green'>✅ admin123 matches</b>" : "<b style='color:red'>❌ no match</b>";
}

echo "<hr><h4>Student Check</h4>";
$result2 = $conn->query("SELECT roll_number, email, password FROM students WHERE roll_number = '2021CS0042'");
$row2 = $result2->fetch_assoc();
if ($row2) {
    echo "Roll Number: " . $row2['roll_number'] . "<br>";
    echo "Email: " . $row2['email'] . "<br>";
    echo "Stored Hash: " . $row2['password'] . "<br>";
    echo "Hash Length: " . strlen($row2['password']) . "<br>";
    echo password_verify("student123", $row2['password']) ? "<b style='color:green'>✅ student123 matches</b>" : "<b style='color:red'>❌ no match with student123</b>";
} else {
    echo "<b style='color:red'>No student found with roll_number 2021CS0042</b>";
}

$result = $conn->query("SELECT email, password FROM admins WHERE email = 'admin@examportal.com'");
$row = $result->fetch_assoc();

if ($row) {
    echo "Email: " . $row['email'] . "<br>";
    echo "Stored Hash: " . $row['password'] . "<br>";
    echo "Hash Length: " . strlen($row['password']) . " (should be 60)<br><br>";

    $test_password = "admin123";
    if (password_verify($test_password, $row['password'])) {
        echo "<b style='color:green'>✅ Password 'admin123' MATCHES this hash!</b>";
    } else {
        echo "<b style='color:red'>❌ Password 'admin123' does NOT match this hash.</b>";
    }
} else {
    echo "No admin found with that email!";
}
?>
