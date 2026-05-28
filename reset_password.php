<?php
// First, update the password to the correct hash
require_once __DIR__ . '/config.php';

$conn = db_connect();

// Generate the hash for UBCLINICADMIN
$password_hash = password_hash('UBCLINICADMIN', PASSWORD_BCRYPT);

// Update the admin user with the hashed password
$stmt = $conn->prepare('UPDATE users SET password = ? WHERE staff_id = ?');
$stmt->bind_param('ss', $password_hash, 'admin');
$stmt->execute();
$stmt->close();

$conn->close();

// Now redirect to login
header('Location: login.php');
?>
