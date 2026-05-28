<?php
require_once __DIR__ . '/config.php';

echo "<h2 style='font-family: Arial;'>MediVault Login Debug</h2>";

// Test 1: Database connection
echo "<h3 style='font-family: Arial;'>Test 1: Database Connection</h3>";
$conn = db_connect();
if ($conn) {
    echo "<p style='color: green; font-family: Arial;'>✓ Database connected successfully</p>";
} else {
    echo "<p style='color: red; font-family: Arial;'>✗ Database connection failed</p>";
    exit;
}

// Test 2: Check if admin user exists
echo "<h3 style='font-family: Arial;'>Test 2: Checking Admin User</h3>";
$result = $conn->query("SELECT id, staff_id, name, password, role FROM users WHERE staff_id = 'admin' LIMIT 1");
if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "<p style='color: green; font-family: Arial;'>✓ Admin user found</p>";
    echo "<table style='font-family: Arial; border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><td style='border: 1px solid #ddd; padding: 8px;'><b>ID:</b></td><td style='border: 1px solid #ddd; padding: 8px;'>" . $user['id'] . "</td></tr>";
    echo "<tr style='background: #f0f0f0;'><td style='border: 1px solid #ddd; padding: 8px;'><b>Staff ID:</b></td><td style='border: 1px solid #ddd; padding: 8px;'>" . $user['staff_id'] . "</td></tr>";
    echo "<tr style='background: #f0f0f0;'><td style='border: 1px solid #ddd; padding: 8px;'><b>Name:</b></td><td style='border: 1px solid #ddd; padding: 8px;'>" . $user['name'] . "</td></tr>";
    echo "<tr style='background: #f0f0f0;'><td style='border: 1px solid #ddd; padding: 8px;'><b>Password Hash:</b></td><td style='border: 1px solid #ddd; padding: 8px; font-size: 11px;'>" . substr($user['password'], 0, 40) . "...</td></tr>";
    echo "<tr style='background: #f0f0f0;'><td style='border: 1px solid #ddd; padding: 8px;'><b>Role:</b></td><td style='border: 1px solid #ddd; padding: 8px;'>" . $user['role'] . "</td></tr>";
    echo "</table>";
    
    // Test 3: Verify password
    echo "<h3 style='font-family: Arial;'>Test 3: Testing Password Verification</h3>";
    $test_password = 'UBCLINICADMIN';
    
    if (password_verify($test_password, $user['password'])) {
        echo "<p style='color: green; font-family: Arial;'>✓ Password 'UBCLINICADMIN' matches the hash!</p>";
        echo "<p style='font-family: Arial; background: #e8f5e9; padding: 10px; border-radius: 5px;'><b>You should be able to login now!</b></p>";
    } else {
        echo "<p style='color: red; font-family: Arial;'>✗ Password 'UBCLINICADMIN' does NOT match</p>";
        echo "<p style='font-family: Arial;'>Updating password now...</p>";
        
        $new_hash = password_hash($test_password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE staff_id = ? LIMIT 1');
        $stmt->bind_param('ss', $new_hash, $staff_id);
        if ($stmt->execute()) {
            echo "<p style='color: green; font-family: Arial;'>✓ Password updated!</p>";
        }
        $stmt->close();
    }
} else {
    echo "<p style='color: red; font-family: Arial;'>✗ Admin user not found in database</p>";
}

$conn->close();

echo "<h3 style='font-family: Arial; margin-top: 30px;'><a href='login.php' style='background: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px;'>Go to Login</a></h3>";
?>
