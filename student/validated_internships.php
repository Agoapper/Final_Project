<?php
// student/validated_internships.php
include '../auth.php';
include '../config.php';

require_login('../login.php');

if (($_SESSION['role'] ?? '') !== 'student') {
    http_response_code(403);
    die("403 - Forbidden");
}

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$currentStudentId = 0;

// Retrieve current student's ID to exclude their own internships
$stmtMe = mysqli_prepare($conn, "SELECT id FROM students WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtMe, "i", $currentUserId);
mysqli_stmt_execute($stmtMe);
if ($meRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMe))) {
    $currentStudentId = (int) $meRow['id'];
}

$offers = [];
$stmt = mysqli_prepare(
    $conn,
    "SELECT o.id, o.title, o.description, o.location, o.created_at,
            s.name AS student_name,
            m.name AS major_name,
            c.company_name
     FROM offer o
     JOIN students s ON o.student_id = s.id
     LEFT JOIN majors m ON s.major_id = m.id
     LEFT JOIN company c ON o.company_contact = c.id
     WHERE o.status = 'completed'
       AND o.student_id <> ?
     ORDER BY o.created_at DESC, o.id DESC"
);
mysqli_stmt_bind_param($stmt, "i", $currentStudentId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $offers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Completed Internships</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Other Students' Completed Internships</h3>
            <a href="Student_index.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Completed Internships</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($offers)): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student</th>
                                    <th>Company</th>
                                    <th>Title & Description</th>
                                    <th>Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($offers as $o): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($o['student_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php if (!empty($o['major_name'])): ?>
                                                <small class="text-muted"><?= htmlspecialchars($o['major_name'], ENT_QUOTES, 'UTF-8') ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($o['company_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($o['title'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                                            <small class="text-muted"><?= nl2br(htmlspecialchars($o['description'] ?? '-', ENT_QUOTES, 'UTF-8')) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($o['location'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No completed internships from other students yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>