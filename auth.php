<?php
// auth.php — include on the FIRST line of every protected page
session_start();

function is_school()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'school';
}

function is_student()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'student';
}

function is_company()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'company';
}

function require_school()
{
    if (!is_school()) {
        http_response_code(403);
        die("403 - Access denied. This page is for school staff only.");
    }
}

function require_student()
{
    if (!is_student()) {
        http_response_code(403);
        die("403 - Access denied. This page is for students only.");
    }
}

function require_company()
{
    if (!is_company()) {
        http_response_code(403);
        die("403 - Access denied. This page is for companies only.");
    }
}
?>