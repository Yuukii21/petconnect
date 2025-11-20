<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check database connection
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'get_comments') {
    if (!isset($_GET['postID']) || empty($_GET['postID'])) {
        echo json_encode(['status' => 'error', 'message' => 'Post ID is required']);
        exit;
    }
    
    $postID = intval($_GET['postID']);
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                c.commentID,
                c.postID,
                c.userID,
                c.guestID,
                c.commentText,
                c.created_at,
                u.username,
                COALESCE(c.display_name, u.username, 'Guest') as display_name,
                c.is_deleted_by_admin
            FROM comments c 
            LEFT JOIN users u ON c.userID = u.userID 
            WHERE c.postID = ? 
            ORDER BY c.created_at ASC
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $postID);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $comments = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'comments' => $comments
        ]);
        
    } catch (Exception $e) {
        error_log("Error in get_comments: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

if ($_POST['action'] == 'post_comment') {
    if (!isset($_POST['postID']) || !isset($_POST['commentText'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit;
    }
    
    $postID = intval($_POST['postID']);
    $commentText = trim($_POST['commentText']);
    
    if (empty($commentText)) {
        echo json_encode(['status' => 'error', 'message' => 'Comment cannot be empty']);
        exit;
    }
    
    $userID = isset($_SESSION['userID']) ? $_SESSION['userID'] : NULL;
    $guestID = isset($_SESSION['guestID']) ? $_SESSION['guestID'] : NULL;
    
    // Use guestID directly as display name (it's already "Guest_53")
    $displayName = $guestID; // This will be "Guest_53"
    
    try {
        $stmt = $conn->prepare("INSERT INTO comments (postID, userID, guestID, commentText, display_name) VALUES (?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("iiiss", $postID, $userID, $guestID, $commentText, $displayName);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
    } catch (Exception $e) {
        error_log("Error in post_comment: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to post comment: ' . $e->getMessage()]);
    }
    exit;
}

if ($_POST['action'] == 'delete_comment') {
    if (!isset($_POST['commentID'])) {
        echo json_encode(['status' => 'error', 'message' => 'Comment ID is required']);
        exit;
    }
    
    $commentID = intval($_POST['commentID']);
    $userID = isset($_SESSION['userID']) ? $_SESSION['userID'] : NULL;
    $guestID = isset($_SESSION['guestID']) ? $_SESSION['guestID'] : NULL;
    $is_admin = isset($_SESSION['adminID']);
    
    try {
        // Check if user/guest owns the comment or if admin
        $stmt = $conn->prepare("SELECT userID, guestID FROM comments WHERE commentID = ?");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $commentID);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $comment = $result->fetch_assoc();
        
        if (!$comment) {
            echo json_encode(['status' => 'error', 'message' => 'Comment not found']);
            exit;
        }
        
        // Allow delete if user owns the comment OR guest owns the comment OR admin
        $canDelete = false;
        if ($is_admin) {
            $canDelete = true;
        } else if ($userID && $comment['userID'] == $userID) {
            $canDelete = true;
        } else if ($guestID && $comment['guestID'] == $guestID) {
            $canDelete = true;
        }
        
        if ($canDelete) {
            if ($is_admin) {
                // Admin delete - mark as deleted instead of actual deletion
                $deleteStmt = $conn->prepare("UPDATE comments SET commentText = 'This comment was deleted by admin', is_deleted_by_admin = 1 WHERE commentID = ?");
            } else {
                // Regular user/guest delete - actual deletion
                $deleteStmt = $conn->prepare("DELETE FROM comments WHERE commentID = ?");
            }
            
            if (!$deleteStmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $deleteStmt->bind_param("i", $commentID);
            
            if ($deleteStmt->execute()) {
                echo json_encode(['status' => 'success']);
            } else {
                throw new Exception("Delete failed: " . $deleteStmt->error);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'You can only delete your own comments']);
        }
        
    } catch (Exception $e) {
        error_log("Error in delete_comment: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete comment: ' . $e->getMessage()]);
    }
    exit;
}

// If no action matches
echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
?>