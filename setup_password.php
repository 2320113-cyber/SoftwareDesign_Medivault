<?php
require_once __DIR__ . '/config.php';

$staff_id = 'admin';
$password = 'UBCLINICADMIN';

// Generate bcrypt hash
$password_hash = password_hash($password, PASSWORD_BCRYPT);

// Update the database
$conn = db_connect();
$stmt = $conn->prepare('UPDATE users SET password = ? WHERE staff_id = ? LIMIT 1');
$stmt->bind_param('ss', $password_hash, $staff_id);

if ($stmt->execute()) {
    echo "<h2 style='color: green; font-family: Arial; text-align: center; padding: 20px;'>✓ Password updated successfully!</h2>";
    echo "<p style='text-align: center; font-family: Arial;'>You can now login with:</p>";
    echo "<p style='text-align: center; font-family: Arial;'><strong>Staff ID:</strong> admin</p>";
    echo "<p style='text-align: center; font-family: Arial;'><strong>Password:</strong> UBCLINICADMIN</p>";
    echo "<p style='text-align: center; font-family: Arial; margin-top: 30px;'><a href='login.php' style='background: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Go to Login</a></p>";
} else {
    echo "<h2 style='color: red; font-family: Arial; text-align: center; padding: 20px;'>Error updating password</h2>";
    echo "<p style='text-align: center; font-family: Arial;'>" . $stmt->error . "</p>";
}

$stmt->close();
$conn->close();
?>
