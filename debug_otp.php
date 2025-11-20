<?php
session_start();
include 'db_connect.php';

echo "<h3>Signup Debug Information</h3>";

// Test database connection
echo "<p><strong>Database Connection:</strong> ";
if ($conn->connect_error) {
    echo "FAILED: " . $conn->connect_error;
} else {
    echo "SUCCESS";
}
echo "</p>";

// Test if we can insert into email_verifications
$test_email = "test@example.com";
$test_otp = "123456";
$expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));

echo "<p><strong>Testing database insert:</strong> ";
// FIX: Changed 'obj_code' to 'otp_code' to match the database schema
$stmt = $conn->prepare("INSERT INTO email_verifications (email, otp_code, expires_at, is_used) VALUES (?, ?, ?, 0)");
$stmt->bind_param("sss", $test_email, $test_otp, $expires_at);

if ($stmt->execute()) {
    echo "SUCCESS - Inserted test record";
    // Clean up
    $conn->query("DELETE FROM email_verifications WHERE email = 'test@example.com'");
} else {
    echo "FAILED: " . $stmt->error;
}
$stmt->close();
echo "</p>";

// Check PHP error logs location
echo "<p><strong>PHP Error Log:</strong> " . ini_get('error_log') . "</p>";

// Check if session is working
echo "<p><strong>Session Status:</strong> ";
if (isset($_SESSION['pending_user'])) {
    echo "Active (Pending User: " . htmlspecialchars($_SESSION['pending_user']['email']) . ")";
} else {
    echo "Inactive (No pending user)";
}
echo "</p>";

// Check error reporting settings
echo "<p><strong>Display Errors:</strong> " . (ini_get('display_errors') ? 'ON' : 'OFF') . "</p>";
echo "<p><strong>Error Reporting Level:</strong> " . ini_get('error_reporting') . "</p>";

$conn->close();
?>
