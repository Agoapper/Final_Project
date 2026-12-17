<?php
// notifications_index.php
include 'auth.php';
include 'config.php';

require_login('login.php');

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die("403 - Invalid or missing CSRF token.");
    }

    try {
        if (isset($_POST['mark_read'], $_POST['notif_id'])) {
            $notifId = (int) $_POST['notif_id'];
            if ($notifId > 0) {
                $stmtRead = mysqli_prepare(
                    $conn,
                    "UPDATE notification n
                     LEFT JOIN students s ON n.student_id = s.id
                     SET n.is_read = 1
                     WHERE n.id = ? AND (n.recipient_id = ? OR (n.recipient_id IS NULL AND s.user_id = ?))"
                );
                mysqli_stmt_bind_param($stmtRead, "iii", $notifId, $userId, $userId);
                mysqli_stmt_execute($stmtRead);
            }
        } elseif (isset($_POST['mark_all_read'])) {
            $stmtAll = mysqli_prepare(
                $conn,
                "UPDATE notification n
                 LEFT JOIN students s ON n.student_id = s.id
                 SET n.is_read = 1
                 WHERE (n.recipient_id = ? OR (n.recipient_id IS NULL AND s.user_id = ?))
                   AND n.is_read = 0"
            );
            mysqli_stmt_bind_param($stmtAll, "ii", $userId, $userId);
            mysqli_stmt_execute($stmtAll);
        } elseif (isset($_POST['delete_notif'], $_POST['notif_id'])) {
            $notifId = (int) $_POST['notif_id'];
            if ($notifId > 0) {
                $stmtDel = mysqli_prepare(
                    $conn,
                    "DELETE n FROM notification n
                     LEFT JOIN students s ON n.student_id = s.id
                     WHERE n.id = ? AND (n.recipient_id = ? OR (n.recipient_id IS NULL AND s.user_id = ?))"
                );
                mysqli_stmt_bind_param($stmtDel, "iii", $notifId, $userId, $userId);
                mysqli_stmt_execute($stmtDel);
            }
        } elseif (isset($_POST['delete_all'])) {
            $stmtDelAll = mysqli_prepare(
                $conn,
                "DELETE n FROM notification n
                 LEFT JOIN students s ON n.student_id = s.id
                 WHERE n.recipient_id = ? OR (n.recipient_id IS NULL AND s.user_id = ?)"
            );
            mysqli_stmt_bind_param($stmtDelAll, "ii", $userId, $userId);
            mysqli_stmt_execute($stmtDelAll);
        }
    } catch (Throwable $e) {
        error_log("notifications_index.php POST: " . $e->getMessage());
        $_SESSION['notif_error'] = "Unable to update notifications.";
    }

    header("Location: notifications_index.php");
    exit;
}

if (!empty($_SESSION['notif_error'])) {
    $errorMsg = (string) $_SESSION['notif_error'];
    unset($_SESSION['notif_error']);
}

$notifications = [];
try {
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
    $res = mysqli_stmt_get_result($stmtList);
    while ($row = mysqli_fetch_assoc($res)) {
        $notifications[] = $row;
    }
} catch (Throwable $e) {
    error_log("notifications_index.php GET: " . $e->getMessage());
    $errorMsg = "Unable to load your notifications right now.";
}

$dashboardUrl = match ($role) {
    'student' => 'student/Student_index.php',
    'school'  => 'school/index.php',
    'company' => 'company/index.php',
    default   => 'login.php',
};

$csrf = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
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
                <?php if ($role === 'school'): ?>
                    <a href="school/notifications.php" class="btn btn-dark btn-sm">Send reminders</a>
                <?php endif; ?>
                <?php if (!empty($notifications)): ?>
                    <form method="POST" action="" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <button type="submit" name="mark_all_read" class="btn btn-outline-secondary btn-sm">
                            Mark all as read
                        </button>
                    </form>
                    <form method="POST" action="" class="m-0" onsubmit="return confirm('Delete all your notifications?');">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <button type="submit" name="delete_all" class="btn btn-outline-danger btn-sm">
                            Delete all
                        </button>
                    </form>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary btn-sm">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Your Inbox</h5>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($notifications)): ?>
                    <div class="list-group-item text-muted py-4 text-center">
                        No notifications yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-start <?= !$n['is_read'] ? 'bg-white fw-semibold' : 'bg-light text-muted' ?>">
                            <div class="me-3">
                                <div class="mb-1">
                                    <?php if (!$n['is_read']): ?>
                                        <span class="badge bg-primary me-1">New</span>
                                    <?php endif; ?>
                                    <?php if (!empty($n['offer_id'])): ?>
                                        <span class="badge bg-secondary me-1">
                                            Offer #<?= (int) $n['offer_id'] ?>
                                            <?= !empty($n['offer_status']) ? '(' . htmlspecialchars($n['offer_status'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                        </span>
                                    <?php endif; ?>
                                    <span><?= nl2br(htmlspecialchars($n['message'] ?? '', ENT_QUOTES, 'UTF-8')) ?></span>
                                </div>
                                <small class="text-muted">
                                    From: <?= htmlspecialchars($n['sender_role'] ?? 'system', ENT_QUOTES, 'UTF-8') ?>
                                    <?= !empty($n['sender_email']) ? '(' . htmlspecialchars($n['sender_email'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                    — <?= htmlspecialchars($n['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </small>
                            </div>

                            <div class="d-flex gap-2 flex-shrink-0">
                                <?php if (!$n['is_read']): ?>
                                    <form method="POST" action="" class="m-0">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="notif_id" value="<?= (int) $n['id'] ?>">
                                        <button type="submit" name="mark_read" class="btn btn-sm btn-outline-secondary">
                                            Mark read
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="" class="m-0" onsubmit="return confirm('Delete this notification?');">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="notif_id" value="<?= (int) $n['id'] ?>">
                                    <button type="submit" name="delete_notif" class="btn btn-sm btn-outline-danger">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>