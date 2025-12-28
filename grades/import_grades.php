<?php
include '../config/db.php';

if (isset($_POST['import'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, "r");
    
    // Skip the header row
    fgetcsv($handle);

    $successCount = 0;
    $errorCount = 0;

    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        // CSV Structure: 0=Student_ID_Code, 1=Name, 2=Subject, 3=Course, 4=Grade
        $sid_code = $conn->real_escape_string($data[0]);
        $subject  = $conn->real_escape_string($data[2]);
        $grade    = $conn->real_escape_string($data[4]);

        // IMPORTANT: Lookup the internal ID and current Course from the students table
        // This makes the import "related" to your current student database
        $lookup = $conn->query("SELECT id, name, course FROM students WHERE student_id = '$sid_code' LIMIT 1");
        
        if ($lookup->num_rows > 0) {
            $student = $lookup->fetch_assoc();
            $internal_id  = $student['id'];
            $student_name = $conn->real_escape_string($student['name']);
            $course       = $conn->real_escape_string($student['course']);

            $sql = "INSERT INTO grades (student_id, student_name, subject, course, grade) 
                    VALUES ('$internal_id', '$student_name', '$subject', '$course', '$grade')";
            
            if ($conn->query($sql)) {
                $successCount++;
            } else {
                $errorCount++;
            }
        } else {
            // Student ID Code not found in the st  udents table
            $errorCount++;
        }
    }

    fclose($handle);
    header("Location: index.php?msg=" . urlencode("Import Complete. Success: $successCount, Failed: $errorCount"));
    exit();
}