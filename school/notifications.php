<?php
// school/notifications.php — send reminders to students still searching + history
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

$schoolUserId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // --- Delete one notification (the D in CRUD) ---
    if (isset($_POST['delete_id'])) {
        $deleteId = (int) $_POST['delete_id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM notification WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $deleteId);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            flash_set('success', "Notification #$deleteId deleted.");
        } else {
            flash_set('warning', "Notification #$deleteId was not found.");
        }
        header("Location: notifications.php");
        exit;
    }

    $message = trim($_POST['message'] ?? '');
    if ($message === '' || mb_strlen($message) > 500) {
        flash_set('danger', 'The message must be between 1 and 500 characters.');
        header("Location: notifications.php");
        exit;
    }

    // Only students whose status is still 'searching' can receive a reminder
    // (checked again here on the server, never trust the form)
    $sql = "INSERT INTO notification (student_id, sent_by, message)
            SELECT s.id, ?, ? FROM students s
            WHERE s.internship_status = 'searching'";
    $types = "is";
    $params = [$schoolUserId, $message];

    if (isset($_POST['send_selected'])) {
        // From students.php: selected IDs only
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['student_ids'] ?? [])),
            fn($id) => $id > 0
        )));
        if (!$ids) {
            flash_set('warning', 'No student selected.');
            header("Location: students.php");
            exit;
        }
        $sql .= " AND s.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")";
        $types .= str_repeat('i', count($ids));
        $params = array_merge($params, $ids);
    } else {
        // "Send to all searching students", optionally limited to one major
        $majorId = (int) ($_POST['major_id'] ?? 0);
        if ($majorId > 0) {
            $sql .= " AND s.major_id = ?";
            $types .= "i";
            $params[] = $majorId;
        }
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $sent = mysqli_stmt_affected_rows($stmt);

    flash_set($sent > 0 ? 'success' : 'warning', $sent > 0
        ? "Reminder sent to $sent student(s)."
        : "No student with status 'searching' matched, nothing was sent.");
    header("Location: notifications.php");
    exit;
}

// Number of students still searching (per major) for the form
$majors = mysqli_query(
    $conn,
    "SELECT m.id, m.name, COUNT(s.id) AS n
     FROM majors m
     LEFT JOIN students s ON s.major_id = m.id AND s.internship_status = 'searching'
     GROUP BY m.id, m.name
     ORDER BY m.name"
);
$searchingTotal = (int) mysqli_fetch_row(mysqli_query(
    $conn,
    "SELECT COUNT(*) FROM students WHERE internship_status = 'searching'"
))[0];

// History: latest 50 notifications
$stmtHistory = mysqli_prepare(
    $conn,
    "SELECT n.id, n.message, n.is_read, s.name AS student_name, s.internship_status, u.email AS sender
     FROM notification n
     JOIN students s ON n.student_id = s.id
     JOIN `user` u ON n.sent_by = u.id
     WHERE u.role = 'school'
     ORDER BY n.id DESC
     LIMIT 50"
);
mysqli_stmt_execute($stmtHistory);
$history = mysqli_stmt_get_result($stmtHistory);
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
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Notifications</h3>
            <a href="index.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
        </div>

        <?= flash_show() ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Send Reminder</h5>
            </div>
            <div class="card-body">
                <p class="mb-3"><strong><?= $searchingTotal ?></strong> student(s) still have no internship (status <em>searching</em>).
                    To pick students one by one, use the <a href="students.php?status=searching">student list</a>.</p>
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="major_id" class="form-label">Send to</label>
                        <select name="major_id" id="major_id" class="form-select">
                            <option value="0">All searching students (<?= $searchingTotal ?>)</option>
                            <?php while ($m = mysqli_fetch_assoc($majors)): ?>
                                <option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?> (<?= (int) $m['n'] ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea name="message" id="message" class="form-control" rows="3" maxlength="500" required>Reminder: you have not registered an internship yet. Please launch your internship process on the platform as soon as possible.</textarea>
                    </div>
                    <button type="submit" name="send_all" class="btn btn-dark">Send reminder</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Sent Notifications (latest 50)</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($history) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student</th>
                                    <th>Current status</th>
                                    <th>Message</th>
                                    <th>Sent by</th>
                                    <th>Read</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($n = mysqli_fetch_assoc($history)): ?>
                                    <tr>
                                        <td><?= (int) $n['id'] ?></td>
                                        <td><?= e($n['student_name']) ?></td>
                                        <td><?= status_badge($n['internship_status']) ?></td>
                                        <td><?= nl2br(e($n['message'])) ?></td>
                                        <td><?= e($n['sender']) ?></td>
                                        <td><?= $n['is_read'] ? 'Yes' : 'No' ?></td>
                                        <td>
                                            <form method="POST" action="" onsubmit="return confirm('Delete notification #<?= (int) $n['id'] ?>?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="delete_id" value="<?= (int) $n['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No notifications sent yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
