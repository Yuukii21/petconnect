<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("INSERT INTO guests () VALUES ()");

    if ($stmt->execute()) {
        $guestID = $conn->insert_id;
        
        // CLEAR any existing user session first
        session_unset();
        
        // SET guest session variables
        $_SESSION['guestID'] = $guestID;
        $_SESSION['is_guest'] = true;
        
        error_log("Guest session created: GuestID = " . $guestID);
        
        echo json_encode([
            'status' => 'success', 
            'guestID' => $guestID,
            'message' => 'Guest session created successfully'
        ]);
    } else {
        error_log("Guest creation failed: " . $stmt->error);
        echo json_encode([
            'status' => 'error', 
            'message' => 'Failed to create guest: ' . $stmt->error
        ]);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Invalid request method'
    ]);
}
?>