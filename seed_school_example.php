<?php
// seed_school.php — run ONCE, then delete this file
include 'config.php';

$email = 'CHOOSE YOU EMAIL';              //  <= PUT YOUR EMAIL 
$password = password_hash('CHOOSE YOU PASSWORD', PASSWORD_DEFAULT);           // <= CHOOSE YOUR PASSWORD
$role = 'school';

$stmt = mysqli_prepare($conn, "INSERT INTO `User` (email, password_hash, role) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sss", $email, $password, $role);
mysqli_stmt_execute($stmt);

echo "School account created. Email: [YOUR EMAIL], Password: [YOUR PASSWORD]. Delete this file now!";
?>