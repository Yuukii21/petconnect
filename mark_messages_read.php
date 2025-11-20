<?php
session_start();
include 'db_connect.php';

// Only proceed if an Admin is logged in and a user_id is provided
if (!isset($_SESSION['adminID']) || !isset($_POST['user_id'])) {
    http_response_code(403);
    echo "Access denied.";
    exit();
}

$user_id = $_POST['user_id'];
$admin_id = $_SESSION['adminID'];

// Mark all unread messages sent *from* the user (is_from_admin = 0) *to* the admin as read.
$stmt = $conn->prepare("
    UPDATE admin_messages 
    SET is_read = 1 
    WHERE user_id = ? AND is_from_admin = 0 AND is_read = 0
");

// Use 'i' for integer type hint for user_id
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    echo "Messages marked as read successfully.";
} else {
    // Log the error for debugging purposes
    error_log("Failed to mark messages as read for user $user_id: " . $stmt->error);
    http_response_code(500);
    echo "Failed to mark messages as read.";
}

$stmt->close();
$conn->close();
?>
