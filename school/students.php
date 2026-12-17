<?php
// school/students.php — list students, filter by major / year / status
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

// --- Read + validate filters (GET) ---
$fMajor  = isset($_GET['major_id']) ? (int) $_GET['major_id'] : 0;
$fYear   = isset($_GET['year']) ? (int) $_GET['year'] : 0;
$fStatus = $_GET['status'] ?? '';
if (!in_array($fStatus, STUDENT_STATUSES, true)) {
    $fStatus = '';
}
$fSearch = trim($_GET['q'] ?? '');

// --- Build query with prepared statement ---
$sql = "SELECT s.id, s.name, s.year, s.internship_status, m.name AS major_name, u.email
        FROM students s
        JOIN `user` u ON s.user_id = u.id
        LEFT JOIN majors m ON s.major_id = m.id
        WHERE 1 = 1";
$types = "";
$params = [];

if ($fMajor > 0) {
    $sql .= " AND s.major_id = ?";
    $types .= "i";
    $params[] = $fMajor;
}
if ($fYear > 0) {
    $sql .= " AND s.year = ?";
    $types .= "i";
    $params[] = $fYear;
}
if ($fStatus !== '') {
    $sql .= " AND s.internship_status = ?";
    $types .= "s";
    $params[] = $fStatus;
}
if ($fSearch !== '') {
    $sql .= " AND (s.name LIKE ? OR u.email LIKE ?)";
    $types .= "ss";
    $like = '%' . $fSearch . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY m.name, s.year, s.name";

$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$students = mysqli_stmt_get_result($stmt);

// Filter dropdown data
$majors = mysqli_query($conn, "SELECT id, name FROM majors ORDER BY name");
$years  = mysqli_query($conn, "SELECT DISTINCT year FROM students WHERE year IS NOT NULL ORDER BY year");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Students</h3>
            <a href="index.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
        </div>

        <?= flash_show() ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Filter</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="q" class="form-label">Name / email</label>
                        <input type="text" name="q" id="q" class="form-control" value="<?= e($fSearch) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="major_id" class="form-label">Major</label>
                        <select name="major_id" id="major_id" class="form-select">
                            <option value="0">All majors</option>
                            <?php while ($m = mysqli_fetch_assoc($majors)): ?>
                                <option value="<?= (int) $m['id'] ?>" <?= $fMajor === (int) $m['id'] ? 'selected' : '' ?>>
                                    <?= e($m['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="year" class="form-label">Year</label>
                        <select name="year" id="year" class="form-select">
                            <option value="0">All</option>
                            <?php while ($y = mysqli_fetch_assoc($years)): ?>
                                <option value="<?= (int) $y['year'] ?>" <?= $fYear === (int) $y['year'] ? 'selected' : '' ?>>
                                    <?= (int) $y['year'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="">All</option>
                            <?php foreach (STUDENT_STATUSES as $s): ?>
                                <option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-dark flex-fill">Filter</button>
                        <a href="students.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Student List (<?= mysqli_num_rows($students) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($students) > 0): ?>
                    <form method="POST" action="notifications.php">
                        <?= csrf_field() ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;"></th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Major</th>
                                        <th>Year</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($st = mysqli_fetch_assoc($students)): ?>
                                        <tr>
                                            <td class="text-center">
                                                <?php if ($st['internship_status'] === 'searching'): ?>
                                                    <input type="checkbox" class="form-check-input" name="student_ids[]" value="<?= (int) $st['id'] ?>">
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e($st['name']) ?></td>
                                            <td><?= e($st['email']) ?></td>
                                            <td><?= e($st['major_name'] ?? '-') ?></td>
                                            <td><?= e($st['year'] ?? '-') ?></td>
                                            <td><?= status_badge($st['internship_status']) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <p class="text-muted small">Only students with status <strong>searching</strong> can be selected for a reminder.</p>
                        <div class="mb-3">
                            <label for="message" class="form-label">Reminder message</label>
                            <textarea name="message" id="message" class="form-control" rows="2" maxlength="500" required>Reminder: you have not registered an internship yet. Please launch your internship process on the platform as soon as possible.</textarea>
                        </div>
                        <button type="submit" name="send_selected" class="btn btn-dark">Send reminder to selected</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted mb-0">No students match these filters.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
