<?php
session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];
    $postInfo = $_POST['post_info'];
    $petClassification = $_POST['pet_classification'];
    $petSpecies = $_POST['pet_species'];
    $photoID = null; // Placeholder for image upload

    $stmt = $conn->prepare("INSERT INTO posts (userID, postInfo, petClassification, petSpecies, photoID) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userID, $postInfo, $petClassification, $petSpecies, $photoID);
    
    if ($stmt->execute()) {
        header("Location: pettalk.php");
        exit();
    } else {
        // Handle error
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
} else {
    // Redirect if not logged in or not a POST request
    header("Location: login.php");
    exit();
}
?>
