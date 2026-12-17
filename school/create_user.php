<?php
// school/create_user.php 
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

$allowedRoles = ['student', 'company', 'school'];
$majorsRes = mysqli_query($conn, "SELECT id, name FROM majors ORDER BY name");
$majors = [];
while ($m = mysqli_fetch_assoc($majorsRes)) {
    $majors[] = $m;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    csrf_check();

    $email    = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $role     = $_POST['role'] ?? 'student';

    $studentName = trim($_POST['student_name'] ?? '');
    $majorId     = isset($_POST['major_id']) && $_POST['major_id'] !== '' ? (int) $_POST['major_id'] : 0;
    $year        = isset($_POST['year']) && $_POST['year'] !== '' ? (int) $_POST['year'] : 0;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('danger', 'Please enter a valid email address.');
        header("Location: create_user.php");
        exit;
    }

    if (strlen($password) < 6) {
        flash_set('danger', 'Password must be at least 6 characters.');
        header("Location: create_user.php");
        exit;
    }

    if (!in_array($role, $allowedRoles, true)) {
        flash_set('danger', 'Invalid user role.');
        header("Location: create_user.php");
        exit;
    }

    // Student fields are strictly required when role is 'student'
    if ($role === 'student') {
        if ($studentName === '') {
            flash_set('danger', 'Student name is required.');
            header("Location: create_user.php");
            exit;
        }
        if ($majorId <= 0) {
            flash_set('danger', 'Please select a major.');
            header("Location: create_user.php");
            exit;
        }
        if ($year < 1 || $year > 8) {
            flash_set('danger', 'Please enter a valid year (1 to 8).');
            header("Location: create_user.php");
            exit;
        }
    }

    try {
        // Check duplicate email in `User`
        $checkStmt = mysqli_prepare($conn, "SELECT id FROM `User` WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($checkStmt, "s", $email);
        mysqli_stmt_execute($checkStmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($checkStmt))) {
            flash_set('warning', 'A user with this email already exists.');
            header("Location: create_user.php");
            exit;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        mysqli_begin_transaction($conn);

        $stmt = mysqli_prepare($conn, "INSERT INTO `User` (email, password_hash, role) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $email, $passwordHash, $role);
        mysqli_stmt_execute($stmt);
        $newUserId = (int) mysqli_insert_id($conn);

        if ($role === 'student') {
            $status = 'searching';
            $stStmt = mysqli_prepare(
                $conn,
                "INSERT INTO students (user_id, name, major_id, year, internship_status) VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stStmt, "isiis", $newUserId, $studentName, $majorId, $year, $status);
            mysqli_stmt_execute($stStmt);
        }

        mysqli_commit($conn);
        flash_set('success', "User account created for " . $email . " (" . $role . ").");
        header("Location: index.php");
        exit;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log("school/create_user.php: " . $e->getMessage());
        flash_set('danger', 'Database error while creating user.');
        header("Location: create_user.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <?= flash_show() ?>

                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Add New User</h5>
                    </div>
                    <div class="card-body">
                        <form name="userForm" method="POST" action="" onsubmit="return validateUserForm()">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password (min. 6 characters)</label>
                                <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                                <div id="pwdError" class="text-danger mt-1" style="display: none; font-size: 0.875em;">
                                    Password must be at least 6 characters!
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role" onchange="toggleStudentFields()" required>
                                    <option value="student" selected>student</option>
                                    <option value="company">company</option>
                                    <option value="school">school</option>
                                </select>
                            </div>

                            <div id="studentExtra" class="border rounded p-3 bg-white mb-4">
                                <div class="fw-semibold mb-2">Student profile</div>

                                <div class="mb-3">
                                    <label for="student_name" class="form-label">Student Name</label>
                                    <input type="text" class="form-control" id="student_name" name="student_name" required>
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-8">
                                        <label for="major_id" class="form-label">Major</label>
                                        <select class="form-select" id="major_id" name="major_id" required>
                                            <option value="" disabled selected>Select Major...</option>
                                            <?php foreach ($majors as $m): ?>
                                                <option value="<?= (int) $m['id'] ?>">
                                                    <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="year" class="form-label">Year</label>
                                        <input type="number" class="form-control" id="year" name="year" min="1" max="8" required>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary">Cancel</a>
                                <button type="submit" name="submit" class="btn btn-success">Save User</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleStudentFields() {
            const isStudent = document.getElementById("role").value === "student";
            const box = document.getElementById("studentExtra");
            box.style.display = isStudent ? "block" : "none";

            document.getElementById("student_name").required = isStudent;
            document.getElementById("major_id").required = isStudent;
            document.getElementById("year").required = isStudent;
        }

        function validateUserForm() {
            const pwd = document.getElementById("password").value;
            const err = document.getElementById("pwdError");
            const input = document.getElementById("password");
            if (pwd.length < 6) {
                err.style.display = "block";
                input.classList.add("is-invalid");
                return false;
            }
            err.style.display = "none";
            input.classList.remove("is-invalid");
            return true;
        }

        toggleStudentFields();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>