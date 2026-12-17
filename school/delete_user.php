<?php
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Method Not Allowed");
}

csrf_check();

$targetId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

if ($targetId <= 0) {
    flash_set('danger', 'Invalid user ID.');
    header("Location: index.php");
    exit;
}

if ($targetId === $currentUserId) {
    flash_set('warning', 'You cannot delete your own active account.');
    header("Location: index.php");
    exit;
}

mysqli_begin_transaction($conn);

try {
    $delStudent = mysqli_prepare($conn, "DELETE FROM students WHERE user_id = ?");
    mysqli_stmt_bind_param($delStudent, "i", $targetId);
    mysqli_stmt_execute($delStudent);

    $delUser = mysqli_prepare($conn, "DELETE FROM `User` WHERE id = ?");
    mysqli_stmt_bind_param($delUser, "i", $targetId);
    mysqli_stmt_execute($delUser);

    if (mysqli_stmt_affected_rows($delUser) === 0) {
        mysqli_rollback($conn);
        flash_set('warning', "User #$targetId was not found.");
        header("Location: index.php");
        exit;
    }

    mysqli_commit($conn);
    flash_set('success', "User #$targetId has been deleted.");
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log("school/delete_user.php: " . $e->getMessage());
    flash_set('danger', 'Unable to delete user (linked records may restrict deletion).');
}

header("Location: index.php");
exit;