<?php
include '../config/db.php';
$id = (int)$_GET['id'];

if ($id > 0) {
    $result = $conn->query("DELETE FROM students WHERE id=$id");
    if ($result) {
        header("Location: index.php?msg=" . urlencode("Student deleted successfully!"));
    } else {
        header("Location: index.php?error=" . urlencode("Failed to delete student."));
    }
} else {
    header("Location: index.php?error=" . urlencode("Invalid student ID."));
}
exit;
?>