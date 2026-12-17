<?php
// seed_demo_offers.php — Run ONCE to create completed demo offers for approved demo students, then DELETE!
require_once __DIR__ . '/config.php';

mysqli_begin_transaction($conn);

try {
    $resCompany = mysqli_query($conn, "SELECT id FROM company ORDER BY id ASC LIMIT 1");
    $companyRow = $resCompany ? mysqli_fetch_assoc($resCompany) : null;

    if ($companyRow) {
        $companyId = (int) $companyRow['id'];
    } else {
        $demoCompanyName = 'Demo Tech Corp';
        $stmtComp = mysqli_prepare($conn, "INSERT INTO company (company_name) VALUES (?)");
        mysqli_stmt_bind_param($stmtComp, "s", $demoCompanyName);
        mysqli_stmt_execute($stmtComp);
        $companyId = (int) mysqli_insert_id($conn);
    }

    $demoOffers = [
        [
            'email'       => 'demo_st6@test.local',
            'title'       => 'Full-Stack Web Developer Intern',
            'description' => 'Built internal REST APIs and dashboard features using PHP, MySQL, and Bootstrap 5.',
            'location'    => 'Paris, France',
            'status'      => 'completed',
        ],
        [
            'email'       => 'demo_st8@test.local',
            'title'       => 'Data Analyst Intern',
            'description' => 'Created SQL reporting queries and automated weekly KPI visualizations.',
            'location'    => 'Lyon, France',
            'status'      => 'completed',
        ],
    ];

    $created = 0;

    foreach ($demoOffers as $offer) {
        $stmtSt = mysqli_prepare(
            $conn,
            "SELECT s.id
             FROM students s
             JOIN `User` u ON s.user_id = u.id
             WHERE u.email = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtSt, "s", $offer['email']);
        mysqli_stmt_execute($stmtSt);
        $stRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSt));

        if (!$stRow) {
            continue;
        }

        $studentId = (int) $stRow['id'];

        $stmtDup = mysqli_prepare(
            $conn,
            "SELECT id FROM offer WHERE student_id = ? AND title = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtDup, "is", $studentId, $offer['title']);
        mysqli_stmt_execute($stmtDup);

        if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmtDup))) {
            $stmtIns = mysqli_prepare(
                $conn,
                "INSERT INTO offer (student_id, company_contact, title, description, location, status)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmtIns,
                "iissss",
                $studentId,
                $companyId,
                $offer['title'],
                $offer['description'],
                $offer['location'],
                $offer['status']
            );
            mysqli_stmt_execute($stmtIns);
            $created++;
        }

        $approvedStatus = 'approved';
        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE students SET internship_status = ? WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, "si", $approvedStatus, $studentId);
        mysqli_stmt_execute($stmtUpd);
    }

    mysqli_commit($conn);
    echo "Done. Created {$created} completed demo offer(s). Delete seed_demo_offers.php now!";
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log("seed_demo_offers.php: " . $e->getMessage());
    http_response_code(500);
    echo "Error creating demo offers.";
}