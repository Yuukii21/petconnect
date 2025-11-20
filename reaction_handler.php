<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postID = $_POST['postID'];
    $reactionType = $_POST['reactionType']; // 'like' or 'dislike'
    
    // Check if user is logged in or is guest
    $userID = null;
    $guestID = null;
    
    if (isset($_SESSION['userID'])) {
        $userID = $_SESSION['userID'];
    } elseif (isset($_SESSION['guestID'])) {
        $guestID = $_SESSION['guestID'];
    } else {
        echo json_encode(['status' => 'error', 'message' => 'You must be logged in or continue as guest to react.']);
        exit();
    }
    
    // Check if user/guest already reacted to this post
    $checkStmt = $conn->prepare("SELECT reactionID, reaction_type FROM reactions WHERE postID = ? AND (userID = ? OR guestID = ?)");
    $checkStmt->bind_param("iii", $postID, $userID, $guestID);
    $checkStmt->execute();
    $existingReaction = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    
    if ($existingReaction) {
        if ($existingReaction['reaction_type'] === $reactionType) {
            // Remove reaction if clicking the same button
            $deleteStmt = $conn->prepare("DELETE FROM reactions WHERE reactionID = ?");
            $deleteStmt->bind_param("i", $existingReaction['reactionID']);
            $deleteStmt->execute();
            $deleteStmt->close();
            $action = 'removed';
        } else {
            // Update reaction if different type
            $updateStmt = $conn->prepare("UPDATE reactions SET reaction_type = ? WHERE reactionID = ?");
            $updateStmt->bind_param("si", $reactionType, $existingReaction['reactionID']);
            $updateStmt->execute();
            $updateStmt->close();
            $action = 'updated';
        }
    } else {
        // Add new reaction
        $insertStmt = $conn->prepare("INSERT INTO reactions (postID, userID, guestID, reaction_type) VALUES (?, ?, ?, ?)");
        $insertStmt->bind_param("iiis", $postID, $userID, $guestID, $reactionType);
        $insertStmt->execute();
        $insertStmt->close();
        $action = 'added';
    }
    
    // Get updated counts
    $countStmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN reaction_type = 'like' THEN 1 ELSE 0 END) as like_count,
            SUM(CASE WHEN reaction_type = 'dislike' THEN 1 ELSE 0 END) as dislike_count
        FROM reactions 
        WHERE postID = ?
    ");
    $countStmt->bind_param("i", $postID);
    $countStmt->execute();
    $result = $countStmt->get_result()->fetch_assoc();
    $countStmt->close();
    
    // Get current user's reaction for this post
    $userReactionStmt = $conn->prepare("SELECT reaction_type FROM reactions WHERE postID = ? AND (userID = ? OR guestID = ?)");
    $userReactionStmt->bind_param("iii", $postID, $userID, $guestID);
    $userReactionStmt->execute();
    $userReactionResult = $userReactionStmt->get_result()->fetch_assoc();
    $userReactionStmt->close();
    
    echo json_encode([
        'status' => 'success',
        'action' => $action,
        'like_count' => $result['like_count'] ?? 0,
        'dislike_count' => $result['dislike_count'] ?? 0,
        'user_reaction' => $userReactionResult['reaction_type'] ?? null
    ]);
    
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>