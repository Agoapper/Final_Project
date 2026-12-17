<?php
// seed_demo_students.php — Run ONCE 
require_once __DIR__ . '/config.php';

$demoStudents = [
    ['email' => 'demo_st1@test.local', 'name' => 'Lucas Martin',  'major_id' => 1, 'year' => 3, 'status' => 'searching'],
    ['email' => 'demo_st2@test.local', 'name' => 'Emma Bernard',  'major_id' => 1, 'year' => 3, 'status' => 'pending_company'],
    ['email' => 'demo_st3@test.local', 'name' => 'Noah Dubois',   'major_id' => 1, 'year' => 4, 'status' => 'pending_school'],
    ['email' => 'demo_st4@test.local', 'name' => 'Chloé Petit',   'major_id' => 2, 'year' => 3, 'status' => 'searching'],
    ['email' => 'demo_st5@test.local', 'name' => 'Hugo Moreau',   'major_id' => 2, 'year' => 3, 'status' => 'pending_school'],
    ['email' => 'demo_st6@test.local', 'name' => 'Léa Laurent',   'major_id' => 2, 'year' => 4, 'status' => 'approved'],
    ['email' => 'demo_st7@test.local', 'name' => 'Enzo Simon',    'major_id' => 3, 'year' => 3, 'status' => 'pending_company'],
    ['email' => 'demo_st8@test.local', 'name' => 'Manon Michel',  'major_id' => 3, 'year' => 4, 'status' => 'approved'],
];

$defaultHash = password_hash('student123', PASSWORD_DEFAULT);
$role = 'student';
$created = 0;

mysqli_begin_transaction($conn);

try {
    foreach ($demoStudents as $st) {
        $stmtCheck = mysqli_prepare($conn, "SELECT id FROM `User` WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtCheck, "s", $st['email']);
        mysqli_stmt_execute($stmtCheck);
        $existingUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck));

        if ($existingUser) {
            $userId = (int) $existingUser['id'];
        } else {
            $stmtUser = mysqli_prepare($conn, "INSERT INTO `User` (email, password_hash, role) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmtUser, "sss", $st['email'], $defaultHash, $role);
            mysqli_stmt_execute($stmtUser);
            $userId = (int) mysqli_insert_id($conn);
        }

        $stmtStCheck = mysqli_prepare($conn, "SELECT id FROM students WHERE user_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtStCheck, "i", $userId);
        mysqli_stmt_execute($stmtStCheck);
        $existingStudent = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStCheck));

        if (!$existingStudent) {
            $stmtStudent = mysqli_prepare(
                $conn,
                "INSERT INTO students (user_id, major_id, name, year, internship_status) VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmtStudent,
                "iisis",
                $userId,
                $st['major_id'],
                $st['name'],
                $st['year'],
                $st['status']
            );
            mysqli_stmt_execute($stmtStudent);
            $created++;
        }
    }

    mysqli_commit($conn);
    echo "Done. Created {$created} demo student(s) (password for all: student123). Delete seed_demo_students.php now!";
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log("seed_demo_students.php: " . $e->getMessage());
    http_response_code(500);
    echo "Error creating demo students.";
}