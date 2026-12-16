<?php
require_once '../auth.php';
require_once '../config.php';

if (!isset($_SESSION['user_id']) || !is_company()) {
    header("Location: ../login.php");
    exit;
}

$companyUserId = (int) $_SESSION['user_id'];


$stmt = mysqli_prepare(
    $conn,
    "SELECT o.id, o.title, o.status, o.created_at,
            s.name AS student_name,
            s.internship_status
     FROM offer o
     JOIN students s ON o.student_id = s.id
     JOIN company c ON o.company_contact = c.id
     WHERE c.company_id = ?
     ORDER BY o.created_at DESC"
);

mysqli_stmt_bind_param($stmt, "i", $companyUserId);
mysqli_stmt_execute($stmt);
$offers = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Company Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand">Company Portal</span>
        <a href="../logout.php" class="btn btn-outline-light btn-sm">
            Logout
        </a>
    </div>
</nav>

<div class="container py-5">

    <h2 class="mb-2">Company Dashboard</h2>
    <p class="text-muted">Manage your internship requests and offers.</p>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-dark text-white">
            Internship Requests
        </div>

        <div class="card-body">

            <?php if (mysqli_num_rows($offers) > 0): ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Offer ID</th>
                                <th>Student</th>
                                <th>Offer Title</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php while ($offer = mysqli_fetch_assoc($offers)): ?>
                            <tr>
                                <td><?= (int)$offer['id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($offer['student_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($offer['title'] ?? 'Not completed') ?>
                                </td>

                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= htmlspecialchars($offer['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="complete_offer.php?id=<?= (int)$offer['id'] ?>"
                                       class="btn btn-primary btn-sm">
                                        Complete Offer
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <div class="alert alert-info mb-0">
                    No internship requests found.
                </div>

            <?php endif; ?>

        </div>
    </div>

</div>

</body>
</html>
