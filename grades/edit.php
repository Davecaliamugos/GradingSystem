<?php
include '../config/db.php';

// Handle update via POST from the edit grade modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $subject = $_POST['subject'] ?? '';
    $grade   = $_POST['grade'] ?? '';

    if ($id > 0 && $subject !== '' && $grade !== '') {
        $stmt = $conn->prepare("UPDATE grades SET subject = ?, grade = ? WHERE id = ?");
        $stmt->bind_param("ssi", $subject, $grade, $id);
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: index.php?msg=" . urlencode("Grade updated successfully!"));
            exit;
        } else {
            $stmt->close();
            header("Location: index.php?error=" . urlencode("Failed to update grade."));
            exit;
        }
    } else {
        header("Location: index.php?error=" . urlencode("Invalid data provided."));
        exit;
    }
}

// Redirect back to grades list
header("Location: index.php");
exit;


