<?php
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $subject = $_POST['subject'];
    $grade = $_POST['grade'];

    $stmt = $conn->prepare("INSERT INTO grades (student_id, subject, grade) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $student_id, $subject, $grade);

    if ($stmt->execute()) {
        header("Location: index.php?msg=" . urlencode("Grade added successfully!"));
    } else {
        header("Location: index.php?error=" . urlencode("Failed to add grade: " . $conn->error));
    }
    $stmt->close();
}
?>