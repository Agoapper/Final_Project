<?php
// notifications_index.php 
include 'auth.php';
include 'config.php';
require_once 'notifications.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$feedback = "";


if (isset($_POST['mark_read'], $_POST['notif_id'])) {
    $notifId = (int) $_POST['notif_id'];
    $stmtRead = mysqli_prepare(
        $conn,
        "UPDATE notification n
         LEFT JOIN students s ON n.student_id = s.id
         SET n.is_read = 1
         WHERE n.id = ? AND (n.recipient_id = ? OR s.user_id = ?)"
    );
    mysqli_stmt_bind_param($stmtRead, "iii", $notifId, $userId, $userId);
    mysqli_stmt_execute($stmtRead);
}

if (isset($_POST['mark_all_read'])) {
    $stmtAll = mysqli_prepare(
        $conn,
        "UPDATE notification n
         LEFT JOIN students s ON n.student_id = s.id
         SET n.is_read = 1
         WHERE (n.recipient_id = ? OR s.user_id = ?) AND n.is_read = 0"
    );
    mysqli_stmt_bind_param($stmtAll, "ii", $userId, $userId);
    mysqli_stmt_execute($stmtAll);
}

if ($role === 'school' && isset($_POST['send_reminder'])) {
    $targetStudentId = (int) ($_POST['target_student_id'] ?? 0); 
    $reminderText = trim($_POST['reminder_message'] ?? '');

    if ($reminderText === '') {
        $feedback = "<div class='alert alert-danger'>Please enter a message before sending.</div>";
    } else {
        if ($targetStudentId > 0) {
            $stmtTarget = mysqli_prepare(
                $conn,
                "SELECT id, user_id, name FROM students WHERE id = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmtTarget, "i", $targetStudentId);
            mysqli_stmt_execute($stmtTarget);
            $st = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtTarget));

            if ($st && create_notification($conn, (int) $st['user_id'], $userId, $reminderText, (int) $st['id'], null)) {
                $feedback = "<div class='alert alert-success'>Reminder sent to <strong>" . htmlspecialchars($st['name']) . "</strong>.</div>";
            }
        } else {
            $resSearch = mysqli_query(
                $conn,
                "SELECT id, user_id FROM students WHERE internship_status = 'searching'"
            );
            $count = 0;
            while ($st = mysqli_fetch_assoc($resSearch)) {
                if (create_notification($conn, (int) $st['user_id'], $userId, $reminderText, (int) $st['id'], null)) {
                    $count++;
                }
            }
            $feedback = "<div class='alert alert-success'>Reminder sent to <strong>{$count}</strong> student(s) currently searching.</div>";
        }
    }
}

$searchingStudents = [];
if ($role === 'school') {
    $resSt = mysqli_query(
        $conn,
        "SELECT s.id, s.name, s.year, m.name AS major_name
         FROM students s
         LEFT JOIN majors m ON s.major_id = m.id
         WHERE s.internship_status = 'searching'
         ORDER BY s.name ASC"
    );
    while ($row = mysqli_fetch_assoc($resSt)) {
        $searchingStudents[] = $row;
    }
}

$stmtList = mysqli_prepare(
    $conn,
    "SELECT n.id, n.message, n.is_read, n.created_at, n.offer_id,
            u.email AS sender_email, u.role AS sender_role,
            o.title AS offer_title, o.status AS offer_status
     FROM notification n
     LEFT JOIN students s ON n.student_id = s.id
     LEFT JOIN `user` u ON n.sent_by = u.id
     LEFT JOIN offer o ON n.offer_id = o.id
     WHERE n.recipient_id = ? OR (n.recipient_id IS NULL AND s.user_id = ?)
     ORDER BY n.is_read ASC, n.created_at DESC, n.id DESC"
);
mysqli_stmt_bind_param($stmtList, "ii", $userId, $userId);
mysqli_stmt_execute($stmtList);
$notifications = mysqli_stmt_get_result($stmtList);

$dashboardUrl = 'login.php';
if ($role === 'student') {
    $dashboardUrl = 'student/Student_index.php';
} elseif ($role === 'school') {
    $dashboardUrl = 'school_index.php';
} elseif ($role === 'company') {
    $dashboardUrl = 'company/index.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Notifications</h3>
            <div class="d-flex gap-2">
                <form method="POST" class="m-0">
                    <button type="submit" name="mark_all_read" class="btn btn-outline-secondary btn-sm">
                        Mark all as read
                    </button>
                </form>
                <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="btn btn-secondary btn-sm">Back to Dashboard</a>
            </div>
        </div>

        <?= $feedback ?>

        <?php if ($role === 'school'): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Send Reminder to Students Without an Internship</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <div class="col-md-4">
                            <label for="target_student_id" class="form-label">Recipient</label>
                            <select name="target_student_id" id="target_student_id" class="form-select">
                                <option value="0">All searching students (<?= count($searchingStudents) ?>)</option>
                                <?php foreach ($searchingStudents as $st): ?>
                                    <option value="<?= (int) $st['id'] ?>">
                                        <?= htmlspecialchars($st['name']) ?>
                                        <?= $st['major_name'] ? ' - ' . htmlspecialchars($st['major_name']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="reminder_message" class="form-label">Message</label>
                            <input type="text" name="reminder_message" id="reminder_message" class="form-control"
                                   value="Reminder: Please update your internship search status or submit your company contact details." required>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" name="send_reminder" class="btn btn-secondary w-100">Send</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Your Inbox</h5>
            </div>
            <div class="list-group list-group-flush">
                <?php if (mysqli_num_rows($notifications) === 0): ?>
                    <div class="list-group-item text-muted py-4 text-center">
                        No notifications yet.
                    </div>
                <?php else: ?>
                    <?php while ($n = mysqli_fetch_assoc($notifications)): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-start <?= !$n['is_read'] ? 'bg-white fw-semibold' : 'bg-light text-muted' ?>">
                            <div class="me-3">
                                <div class="mb-1">
                                    <?php if (!$n['is_read']): ?>
                                        <span class="badge bg-primary me-1">New</span>
                                    <?php endif; ?>
                                    <?php if (!empty($n['offer_id'])): ?>
                                        <span class="badge bg-secondary me-1">
                                            Offer #<?= (int) $n['offer_id'] ?>
                                            <?= $n['offer_status'] ? '(' . htmlspecialchars($n['offer_status']) . ')' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($n['message']) ?></span>
                                </div>
                                <small class="text-muted">
                                    From: <?= htmlspecialchars($n['sender_role'] ?? 'system') ?>
                                    (<?= htmlspecialchars($n['sender_email'] ?? '') ?>)
                                    • <?= htmlspecialchars($n['created_at']) ?>
                                </small>
                            </div>

                            <?php if (!$n['is_read']): ?>
                                <form method="POST" class="m-0">
                                    <input type="hidden" name="notif_id" value="<?= (int) $n['id'] ?>">
                                    <button type="submit" name="mark_read" class="btn btn-sm btn-outline-secondary">
                                        Mark read
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>