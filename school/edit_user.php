<?php
// school/edit_user.php
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

$allowedRoles = ['student', 'company', 'school'];
$userId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);

if ($userId <= 0) {
    flash_set('danger', 'Invalid user ID.');
    header("Location: index.php");
    exit;
}

$stmtLoad = mysqli_prepare(
    $conn,
    "SELECT u.id, u.email, u.role,
            s.id AS student_id, s.name AS student_name, s.major_id, s.year
     FROM `User` u
     LEFT JOIN students s ON s.user_id = u.id
     WHERE u.id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmtLoad, "i", $userId);
mysqli_stmt_execute($stmtLoad);
$userData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtLoad));

if (!$userData) {
    flash_set('danger', 'User not found.');
    header("Location: index.php");
    exit;
}

$majorsRes = mysqli_query($conn, "SELECT id, name FROM majors ORDER BY name");
$majors = [];
while ($m = mysqli_fetch_assoc($majorsRes)) {
    $majors[] = $m;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    csrf_check();

    $email       = trim($_POST['email'] ?? '');
    $role        = $_POST['role'] ?? 'student';
    $newPassword = (string) ($_POST['password'] ?? '');

    $studentName = trim($_POST['student_name'] ?? '');
    $majorId     = isset($_POST['major_id']) && $_POST['major_id'] !== '' ? (int) $_POST['major_id'] : null;
    $year        = isset($_POST['year']) && $_POST['year'] !== '' ? (int) $_POST['year'] : null;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('danger', 'Please enter a valid email address.');
        header("Location: edit_user.php?id=" . $userId);
        exit;
    }

    if (!in_array($role, $allowedRoles, true)) {
        flash_set('danger', 'Invalid role.');
        header("Location: edit_user.php?id=" . $userId);
        exit;
    }

    if ($newPassword !== '' && strlen($newPassword) < 6) {
        flash_set('danger', 'New password must be at least 6 characters.');
        header("Location: edit_user.php?id=" . $userId);
        exit;
    }

    if ($role === 'student') {
        if ($studentName === '') {
            flash_set('danger', 'Student name is required.');
            header("Location: edit_user.php?id=" . $userId);
            exit;
        }
        if ($majorId === null || $majorId <= 0) {
            flash_set('danger', 'Please select a major.');
            header("Location: edit_user.php?id=" . $userId);
            exit;
        }
        if ($year === null || $year < 1 || $year > 8) {
            flash_set('danger', 'Please enter a valid year (1 to 8).');
            header("Location: edit_user.php?id=" . $userId);
            exit;
        }
    }

    try {
        $dupStmt = mysqli_prepare($conn, "SELECT id FROM `User` WHERE email = ? AND id <> ? LIMIT 1");
        mysqli_stmt_bind_param($dupStmt, "si", $email, $userId);
        mysqli_stmt_execute($dupStmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($dupStmt))) {
            flash_set('warning', 'Another account already uses this email.');
            header("Location: edit_user.php?id=" . $userId);
            exit;
        }

        mysqli_begin_transaction($conn);

        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updUser = mysqli_prepare($conn, "UPDATE `User` SET email = ?, password_hash = ?, role = ? WHERE id = ?");
            mysqli_stmt_bind_param($updUser, "sssi", $email, $hash, $role, $userId);
        } else {
            $updUser = mysqli_prepare($conn, "UPDATE `User` SET email = ?, role = ? WHERE id = ?");
            mysqli_stmt_bind_param($updUser, "ssi", $email, $role, $userId);
        }
        mysqli_stmt_execute($updUser);

        if ($role === 'student') {
            if (!empty($userData['student_id'])) {
                $stId = (int) $userData['student_id'];
                $updSt = mysqli_prepare(
                    $conn,
                    "UPDATE students SET name = ?, major_id = ?, year = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($updSt, "siii", $studentName, $majorId, $year, $stId);
                mysqli_stmt_execute($updSt);
            } else {
                $status = 'searching';
                $insSt = mysqli_prepare(
                    $conn,
                    "INSERT INTO students (user_id, name, major_id, year, internship_status) VALUES (?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($insSt, "isiis", $userId, $studentName, $majorId, $year, $status);
                mysqli_stmt_execute($insSt);
            }
        }

        mysqli_commit($conn);
        flash_set('success', "User #" . $userId . " updated.");
        header("Location: edit_user.php?id=" . $userId);
        exit;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log("school/edit_user.php: " . $e->getMessage());
        flash_set('danger', 'Database error while updating user.');
        header("Location: edit_user.php?id=" . $userId);
        exit;
    }
}

$curEmail       = $_POST['email'] ?? $userData['email'];
$curRole        = $_POST['role'] ?? $userData['role'];
$curStudentName = $_POST['student_name'] ?? ($userData['student_name'] ?? '');
$curMajorId     = isset($_POST['major_id']) ? (int) $_POST['major_id'] : (int) ($userData['major_id'] ?? 0);
$curYear        = isset($_POST['year']) ? (int) $_POST['year'] : (int) ($userData['year'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <?= flash_show() ?>

                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Edit User #<?= (int) $userData['id'] ?></h5>
                        <a href="index.php" class="btn btn-sm btn-dark">Back</a>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="edit_user.php?id=<?= (int) $userData['id'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $userData['id'] ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= htmlspecialchars($curEmail, ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">New Password (leave blank to keep current)</label>
                                <input type="password" class="form-control" id="password" name="password" minlength="6">
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role" onchange="toggleStudentBox()" required>
                                    <?php foreach ($allowedRoles as $r): ?>
                                        <option value="<?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $curRole === $r ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div id="studentBox" class="border rounded p-3 bg-white mb-4">
                                <div class="fw-semibold mb-2">Student profile</div>

                                <div class="mb-3">
                                    <label for="student_name" class="form-label">Name</label>
                                    <input type="text" class="form-control" id="student_name" name="student_name"
                                           value="<?= htmlspecialchars($curStudentName, ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-8">
                                        <label for="major_id" class="form-label">Major</label>
                                        <select class="form-select" id="major_id" name="major_id">
                                            <option value="" disabled <?= $curMajorId <= 0 ? 'selected' : '' ?>>Select Major...</option>
                                            <?php foreach ($majors as $m): ?>
                                                <option value="<?= (int) $m['id'] ?>"
                                                    <?= $curMajorId === (int) $m['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="year" class="form-label">Year</label>
                                        <input type="number" class="form-control" id="year" name="year" min="1" max="8"
                                               value="<?= $curYear > 0 ? (int) $curYear : '' ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary">Cancel</a>
                                <button type="submit" name="update" class="btn btn-warning">Update Data</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ((int) $userData['id'] !== (int) $_SESSION['user_id']): ?>
                    <div class="card border-danger shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold text-danger">Delete this user</div>
                                <small class="text-muted">This action cannot be undone.</small>
                            </div>
                            <form method="POST" action="delete_user.php"
                                  onsubmit="return confirm('Delete user #<?= (int) $userData['id'] ?>?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $userData['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleStudentBox() {
            const isStudent = document.getElementById("role").value === "student";
            document.getElementById("studentBox").style.display = isStudent ? "block" : "none";
            document.getElementById("student_name").required = isStudent;
            document.getElementById("major_id").required = isStudent;
            document.getElementById("year").required = isStudent;
        }
        toggleStudentBox();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>