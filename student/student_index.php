<?php
// student/Student_index.php
include '../auth.php';
include '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmtUser = mysqli_prepare($conn, "SELECT id, email, role FROM `User` WHERE id = ?");
mysqli_stmt_bind_param($stmtUser, "i", $userId);
mysqli_stmt_execute($stmtUser);
$userInfo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUser));

$stmtStudent = mysqli_prepare(
    $conn,
    "SELECT s.id, s.name, s.major_id, m.name AS major_name, s.year, s.internship_status
     FROM Students s
     LEFT JOIN majors m ON s.major_id = m.id
     WHERE s.user_id = ?"
);
mysqli_stmt_bind_param($stmtStudent, "i", $userId);
mysqli_stmt_execute($stmtStudent);
$studentInfo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStudent));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">My Account</h5>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>ID:</strong> <?= (int) $userInfo['id'] ?></p>
                <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($userInfo['email']) ?></p>
                <?php if ($studentInfo): ?>
                    <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($studentInfo['name']) ?></p>
                    <p class="mb-1"><strong>Major:</strong> <?= htmlspecialchars($studentInfo['major_name'] ) ?></p>
                    <p class="mb-1"><strong>Year:</strong> <?= htmlspecialchars($studentInfo['year'] ) ?></p>
                    <p class="mb-0">
                        <strong>Internship Status:</strong>
                        <span class="badge bg-info text-dark"><?= htmlspecialchars($studentInfo['internship_status']) ?></span>
                    </p>
                <?php else: ?>
                    <p class="text-muted small mb-0">No student profile linked yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3 d-md-flex">
                    <a href="launch_internship.php" class="btn btn-secondary text-white btn-lg flex-fill">
                        Launch of the internship process
                    </a>
                    <a href="progress.php" class="btn btn-secondary text-white btn-lg flex-fill">
                        View Progress
                    </a>
                    <a href="validated_internships.php" class="btn btn-secondary text-white btn-lg flex-fill">
                        View other students' completed internships
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>