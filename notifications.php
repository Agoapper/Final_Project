<?php
// notifications.php

function create_notification(
    mysqli $conn,
    int $recipientUserId,
    int $sentByUserId,
    string $message,
    ?int $studentId = null,
    ?int $offerId = null
): bool {
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO notification (recipient_id, student_id, offer_id, sent_by, message, is_read)
         VALUES (?, ?, ?, ?, ?, 0)"
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, "iiiis", $recipientUserId, $studentId, $offerId, $sentByUserId, $message);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function notify_schools(
    mysqli $conn,
    int $sentByUserId,
    string $message,
    ?int $studentId = null,
    ?int $offerId = null
): void {
    $res = mysqli_query($conn, "SELECT id FROM `user` WHERE role = 'school'");
    if (!$res) {
        return;
    }
    while ($row = mysqli_fetch_assoc($res)) {
        create_notification($conn, (int) $row['id'], $sentByUserId, $message, $studentId, $offerId);
    }
}