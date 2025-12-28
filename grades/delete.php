<?php
include '../config/db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM grades WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: index.php?msg=" . urlencode("Grade deleted successfully!"));
    } else {
        header("Location: index.php?error=" . urlencode("Failed to delete grade: " . $conn->error));
    }
    $stmt->close();
}
?>