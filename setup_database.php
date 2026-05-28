<?php
require_once __DIR__ . '/config.php';

$conn = db_connect();

echo "<h1 style='font-family: Arial; text-align: center; color: #2563eb;'>MediVault Database Update</h1>";
echo "<div style='max-width: 600px; margin: 30px auto; font-family: Arial;'>";

// Check if reason column exists in appointments table
$result = $conn->query("SHOW COLUMNS FROM appointments LIKE 'reason'");

if ($result && $result->num_rows === 0) {
    echo "<h2>Adding 'reason' column to appointments table...</h2>";
    
    if ($conn->query("ALTER TABLE appointments ADD COLUMN reason LONGTEXT DEFAULT NULL AFTER type")) {
        echo "<p style='color: green;'>✓ 'reason' column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding column: " . $conn->error . "</p>";
    }
} else {
    echo "<h2>Database is already up to date</h2>";
    echo "<p style='color: green;'>✓ All required columns exist</p>";
}

$conn->close();

echo "<p style='margin-top: 30px; text-align: center;'>";
echo "<a href='patient_search.php' style='background: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Go to Patient Search</a>";
echo "</p>";
echo "</div>";
?>
