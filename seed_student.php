<?php
// seed_school.php — run ONCE, then delete this file
include 'config.php';

$email = 'student_test@gmail.com';
$password = password_hash('student123', PASSWORD_DEFAULT);
$role = 'student';

$stmt = mysqli_prepare($conn, "INSERT INTO `User` (email, password_hash, role) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sss", $email, $password, $role);
mysqli_stmt_execute($stmt);

echo "Student account created. Email: student_test@gmail.com, Password: student123. Delete this file now!";
?>