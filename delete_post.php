<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['userID']) && !isset($_SESSION['adminID'])) {
    header("Location: login.php");
    exit();
}

$userID = $_SESSION['userID'] ?? null;
$is_admin = isset($_SESSION['adminID']);

if (!isset($_POST['postID']) || empty($_POST['postID'])) {
    header("Location: myaccount.php?status=error");
    exit();
}

$postID = $_POST['postID'];
$is_admin_delete = isset($_POST['is_admin']) && $_POST['is_admin'] == '1';

$conn->begin_transaction();

try {
    if ($is_admin && $is_admin_delete) {
        // Admin deleting any post - mark as deleted by admin instead of actual deletion
        $stmt = $conn->prepare("UPDATE posts SET postInfo = 'This post was deleted by admin', photoID = NULL, is_deleted_by_admin = 1 WHERE postID = ?");
        $stmt->bind_param("i", $postID);
        
        if ($stmt->execute()) {
            $conn->commit();
            header("Location: myaccount.php?status=deleted");
        } else {
            throw new Exception("Admin delete failed: " . $stmt->error);
        }
        $stmt->close();
    } else {
        // Regular user deleting their own post
        $stmt = $conn->prepare("SELECT photoID FROM posts WHERE postID = ? AND userID = ?");
        $stmt->bind_param("ii", $postID, $userID);
        $stmt->execute();
        $result = $stmt->get_result();
        $post = $result->fetch_assoc();
        $stmt->close();

        if (!$post) {
            header("Location: myaccount.php?status=error");
            $conn->rollback();
            exit();
        }

        $photoID = $post['photoID'];

        $stmt = $conn->prepare("DELETE FROM posts WHERE postID = ? AND userID = ?");
        $stmt->bind_param("ii", $postID, $userID);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                if (!empty($photoID)) {
                    $file_path = "uploads/" . $photoID;
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
                $conn->commit();
                header("Location: myaccount.php?status=deleted");
            } else {
                header("Location: myaccount.php?status=error");
            }
        } else {
            throw new Exception("Delete failed: " . $stmt->error);
        }
        $stmt->close();
    }
    
} catch (Exception $e) {
    $conn->rollback();
    header("Location: myaccount.php?status=error");
}

$conn->close();
exit();
?>