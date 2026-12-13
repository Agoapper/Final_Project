<?php
// index.php
include 'auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

switch ($_SESSION['role']) {
    case 'school':
        header("Location: index_school.php");
        exit;
    case 'student':
        header("Location: student/student_index.php");
        exit;
    case 'company':
        header("Location: index_company.php");
        exit;
    default:
        header("Location: logout.php");
        exit;
}
?>