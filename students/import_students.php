<?php
session_start(); // Start session to pass message to the next page
include '../config/db.php';

if (isset($_POST['import'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    $successCount = 0;
    $errorCount = 0;

    if ($_FILES['csv_file']['size'] > 0) {
        $handle = fopen($file, "r");
        fgetcsv($handle); // Skip header row

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $student_id = $conn->real_escape_string($data[0]);
            $name       = $conn->real_escape_string($data[1]);
            $email      = $conn->real_escape_string($data[2]);
            $course     = $conn->real_escape_string($data[3]);
            $year_level = $conn->real_escape_string($data[4]);
            $default_pass = password_hash('123456', PASSWORD_DEFAULT);

            $sql = "INSERT INTO students (student_id, name, email, course, year_level, password) 
                    VALUES ('$student_id', '$name', '$email', '$course', '$year_level', '$default_pass')";
            
            if ($conn->query($sql)) {
                $successCount++;
            } else {
                $errorCount++;
            }
        }
        fclose($handle);
    }
    
}
header("Location: index.php?msg=" . urlencode("Import Complete. Success: $successCount, Failed: $errorCount"));
exit;