<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($conn)) {
    require_once __DIR__ . '/config.php';
}

$unreadNotifCount = 0;
if (isset($_SESSION['user_id'])) {
    $uid = (int) $_SESSION['user_id'];
    $stmtNotif = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM notification n
         LEFT JOIN students s ON n.student_id = s.id
         WHERE (n.recipient_id = ? OR (n.recipient_id IS NULL AND s.user_id = ?))
           AND n.is_read = 0"
    );
    if ($stmtNotif) {
        mysqli_stmt_bind_param($stmtNotif, "ii", $uid, $uid);
        mysqli_stmt_execute($stmtNotif);
        $resNotif = mysqli_stmt_get_result($stmtNotif);
        $unreadNotifCount = (int) (mysqli_fetch_assoc($resNotif)['total'] ?? 0);
        mysqli_stmt_close($stmtNotif);
    }
}
?>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="/internship_platform/index.php">Internship Platform</a>
        <div class="d-flex align-items-center gap-2">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (function_exists('is_school') && is_school()): ?>
                    <a href="/internship_platform/school/students.php" class="btn btn-outline-light btn-sm">Students</a>
                <?php endif; ?>

                <a href="/internship_platform/notifications_index.php" class="btn btn-outline-light btn-sm">
                    Notifications
                    <?php if ($unreadNotifCount > 0): ?>
                        <span class="badge bg-danger"><?= $unreadNotifCount ?></span>
                    <?php endif; ?>
                </a>

                <span class="text-white small">
                    <?= htmlspecialchars($_SESSION['email']) ?>
                    <span class="badge bg-secondary"><?= htmlspecialchars($_SESSION['role']) ?></span>
                </span>
                <a href="/internship_platform/logout.php" class="btn btn-danger btn-sm">Logout</a>
            <?php else: ?>
                <a href="/internship_platform/login.php" class="btn btn-outline-light btn-sm">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>