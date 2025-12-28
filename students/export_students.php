<?php
include '../config/db.php';

if (ob_get_length()) ob_end_clean();

$filename = "students_list_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Column headers matching your database
fputcsv($output, ['Student ID', 'Name', 'Email', 'Course', 'Year Level']);

$query = "SELECT student_id, name, email, course, year_level FROM students ORDER BY name ASC";
$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
exit;