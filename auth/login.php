<?php
session_start();
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'student';
    $user_id = $_POST['user_id'] ?? '';
    $password = $_POST['password'] ?? '';

    // --- NEW VALIDATION BLOCK ---
    // Matches format: XX-XX-XX where X is a digit
    $id_pattern = "/^\d{2}-\d{2}-\d{2}$/";

    if ($role === 'student' && !preg_match($id_pattern, $user_id)) {
        header("Location: ../login.php?error=Invalid ID format. Use 00-00-00");
        exit();
    }
    // ----------------------------

    if ($role === 'admin') {
        // ... (rest of your admin code stays the same)
        $sql = "SELECT * FROM users WHERE username=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin'] = true;
            $_SESSION['admin_id'] = $user['id'];
            header("Location: ../dashboard.php");
            exit();
        } else {
            header("Location: ../login.php?error=Invalid admin credentials");
            exit();
        }
    } else {
        // Student login
        $stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ? LIMIT 1");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();

        if ($student) {
            $is_valid = false;
            if (!empty($student['password'])) {
                if (password_verify($password, $student['password'])) {
                    $is_valid = true;
                } elseif ($password === $student['password']) {
                    $is_valid = true;
                }
            } elseif ($password === $user_id) {
                $is_valid = true;
            }

            if ($is_valid) {
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_student_id'] = $student['student_id'];
                header("Location: ../student_dashboard.php");
                exit();
            }
        }

        header("Location: ../login.php?error=Invalid Student ID or password.");
        exit();
    }
}

header("Location: ../login.php");
exit();
?>