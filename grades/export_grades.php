<?php
include '../config/db.php';

if (ob_get_length()) ob_end_clean();

$filename = "grades_template_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Headers match the import order exactly
fputcsv($output, ['Student_ID_Code', 'Name', 'Subject', 'Course', 'Grade']);

// Select data using JOIN to ensure we have the correct code and course
$query = "SELECT s.student_id, s.name, g.subject, s.course, g.grade
          FROM grades g 
          INNER JOIN students s ON g.student_id = s.id 
          ORDER BY s.name ASC";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
exit;