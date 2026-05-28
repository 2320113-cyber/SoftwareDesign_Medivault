<?php
require_once __DIR__ . '/config.php';

echo "<h1 style='font-family: Arial; color: #2563eb; text-align: center;'>MediVault Login Fix</h1>";
echo "<div style='font-family: Arial; max-width: 600px; margin: 30px auto; padding: 20px; background: #f5f5f5; border-radius: 8px;'>";

// Step 1: Connect to database
echo "<h2>Step 1: Connecting to Database...</h2>";
$conn = db_connect();
echo "<p style='color: green;'>✓ Connected to database</p>";

// Step 2: Check if admin user exists
echo "<h2>Step 2: Checking Admin User...</h2>";
$result = $conn->query("SELECT * FROM users WHERE staff_id = 'admin'");

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "<p style='color: green;'>✓ Admin user found</p>";
    echo "<pre style='background: white; padding: 10px; border: 1px solid #ddd; border-radius: 4px;'>";
    echo "Staff ID: " . $user['staff_id'] . "\n";
    echo "Name: " . $user['name'] . "\n";
    echo "Role: " . $user['role'] . "\n";
    echo "Password Hash: " . $user['password'] . "\n";
    echo "</pre>";
} else {
    echo "<p style='color: red;'>✗ Admin user NOT found</p>";
}

// Step 3: Update password with proper hash
echo "<h2>Step 3: Updating Password...</h2>";
$new_password = 'UBCLINICADMIN';
$hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

echo "<p>New hash being stored:</p>";
echo "<pre style='background: white; padding: 10px; border: 1px solid #ddd; border-radius: 4px; word-break: break-all;'>" . $hashed_password . "</pre>";

$update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE staff_id = 'admin'");
$update_stmt->bind_param("s", $hashed_password);

if ($update_stmt->execute()) {
    echo "<p style='color: green;'>✓ Password updated successfully</p>";
    $update_stmt->close();
} else {
    echo "<p style='color: red;'>✗ Failed to update password: " . $update_stmt->error . "</p>";
}

// Step 4: Verify the password works
echo "<h2>Step 4: Testing Password Verification...</h2>";

// Get the updated record
$result = $conn->query("SELECT password FROM users WHERE staff_id = 'admin'");
$user = $result->fetch_assoc();
$stored_hash = $user['password'];

// Test if password matches
if (password_verify($new_password, $stored_hash)) {
    echo "<p style='color: green;'>✓ Password verification WORKS!</p>";
} else {
    echo "<p style='color: red;'>✗ Password verification FAILED</p>";
}

$conn->close();

// Step 5: Ready to login
echo "<h2>Step 5: Ready to Login!</h2>";
echo "<p style='color: green; font-weight: bold;'>✓ Your account is now set up</p>";
echo "<p>Staff ID: <strong>admin</strong></p>";
echo "<p>Password: <strong>UBCLINICADMIN</strong></p>";

echo "<p style='margin-top: 30px;'>";
echo "<a href='login.php' style='display: inline-block; background: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px;'>Go to Login Page</a>";
echo "</p>";

echo "</div>";
?>
