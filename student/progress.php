<?php
// student/progress.php
require_once '../auth.php';
require_once '../config.php';

// 1. Auth guard + contrôle de rôle côté serveur
if (!isset($_SESSION['user_id']) || !is_student()) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$student = null;
$offer = null;
$errorMsg = "";

// 2. Requêtes préparées + gestion propre des erreurs
try {
    $stmtStudent = mysqli_prepare(
        $conn,
        "SELECT id, name, year, internship_status
         FROM students
         WHERE user_id = ?
         LIMIT 1"
    );
    if (!$stmtStudent) {
        throw new Exception("Prepare student failed: " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmtStudent, "i", $userId);
    mysqli_stmt_execute($stmtStudent);
    $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStudent));

    if ($student) {
        $studentId = (int) $student['id'];

        $stmtOffer = mysqli_prepare(
            $conn,
            "SELECT o.id, o.title, o.description, o.location,
                    o.start_date, o.end_date, o.salary, o.status, o.created_at,
                    o.latitude, o.longitude,
                    c.company_name, c.contact_name, c.contact_email, c.phone
             FROM offer o
             LEFT JOIN company c ON o.company_contact = c.id
             WHERE o.student_id = ?
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT 1"
        );
        if (!$stmtOffer) {
            throw new Exception("Prepare offer failed: " . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmtOffer, "i", $studentId);
        mysqli_stmt_execute($stmtOffer);
        $offer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtOffer));
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $errorMsg = "Unable to load your internship progress right now.";
}

// 3. Normalisation du statut avec liste blanche stricte
$rawStatus = (string) ($offer['status'] ?? ($student['internship_status'] ?? ''));
$allowedStatuses = [
    'pending_company',
    'pending_school',
    'approved',
    'accepted',
    'validated',
    'completed',
    'rejected',
    'cancelled',
];
$status = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'none';

$stepIndex = match ($status) {
    'pending_company' => 1,
    'pending_school'  => 2,
    'approved', 'accepted', 'validated', 'completed' => 3,
    default => 0,
};

$isRejected = in_array($status, ['rejected', 'cancelled'], true);

$badgeClass = match ($status) {
    'pending_company' => 'bg-warning text-dark',
    'pending_school'  => 'bg-info text-dark',
    'approved', 'accepted', 'validated', 'completed' => 'bg-success',
    'rejected', 'cancelled' => 'bg-danger',
    default => 'bg-secondary',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internship Progress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include '../navbar.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Internship Progress</h3>
            <p class="text-muted mb-0">Track the status of your internship request and offer details.</p>
        </div>
        <a href="Student_index.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
    </div>

    <?php if ($errorMsg !== ""): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
    <?php elseif (!$student): ?>
        <div class="alert alert-warning">Student profile not found for this account.</div>
    <?php elseif (!$offer): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <h5 class="mb-2">No internship process started yet</h5>
                <p class="text-muted mb-3">You haven't submitted a company contact for your internship yet.</p>
                <a href="launch_internship.php" class="btn btn-dark">Launch Internship Process</a>
            </div>
        </div>
    <?php else: ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span>Request #<?= (int) $offer['id'] ?> — Current Status</span>
                <span class="badge <?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars($status) ?></span>
            </div>
            <div class="card-body">
                <?php if ($isRejected): ?>
                    <div class="alert alert-danger mb-3">
                        This internship request was <strong><?= htmlspecialchars($status) ?></strong>. You can start a new internship process from your dashboard.
                    </div>
                    <a href="launch_internship.php" class="btn btn-dark btn-sm">Start New Internship Process</a>
                <?php else: ?>
                    <div class="row text-center g-3">
                        <div class="col-md-4">
                            <div class="p-3 rounded border <?= $stepIndex >= 1 ? 'border-success bg-white' : 'bg-light text-muted' ?>">
                                <div class="fw-bold">Step 1: Company Info Sent</div>
                                <small class="text-muted">Waiting for company to complete offer details</small>
                                <div class="mt-2">
                                    <?php if ($stepIndex > 1): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">In Progress</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded border <?= $stepIndex >= 2 ? 'border-info bg-white' : 'bg-light text-muted' ?>">
                                <div class="fw-bold">Step 2: School Validation</div>
                                <small class="text-muted">Offer submitted, awaiting school approval</small>
                                <div class="mt-2">
                                    <?php if ($stepIndex > 2): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php elseif ($stepIndex === 2): ?>
                                        <span class="badge bg-info text-dark">In Progress</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pending</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded border <?= $stepIndex >= 3 ? 'border-success bg-white' : 'bg-light text-muted' ?>">
                                <div class="fw-bold">Step 3: Approved</div>
                                <small class="text-muted">Internship offer validated by school</small>
                                <div class="mt-2">
                                    <?php if ($stepIndex >= 3): ?>
                                        <span class="badge bg-success">Validated</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pending</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-dark text-white">
                        Company Contact
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Company:</strong> <?= htmlspecialchars($offer['company_name'] ?? '—') ?></p>
                        <p class="mb-2"><strong>Contact Person:</strong> <?= htmlspecialchars($offer['contact_name'] ?? '—') ?></p>
                        <p class="mb-2"><strong>Email:</strong> <?= htmlspecialchars($offer['contact_email'] ?? '—') ?></p>
                        <p class="mb-0"><strong>Phone:</strong> <?= htmlspecialchars($offer['phone'] ?: 'Not provided') ?></p>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-dark text-white">
                        Internship Offer Details
                    </div>
                    <div class="card-body">
                        <?php if ($status === 'pending_company' && empty($offer['title'])): ?>
                            <div class="alert alert-warning mb-0">
                                The company has not filled in the internship offer details yet. You will see the title, description, dates, and location here as soon as they submit it.
                            </div>
                        <?php else: ?>
                            <p class="mb-2"><strong>Title:</strong> <?= htmlspecialchars($offer['title'] ?? '—') ?></p>
                            <p class="mb-2"><strong>Location:</strong> <?= htmlspecialchars($offer['location'] ?? '—') ?></p>
                            <p class="mb-2">
                                <strong>Dates:</strong>
                                <?= htmlspecialchars($offer['start_date'] ?? '—') ?> → <?= htmlspecialchars($offer['end_date'] ?? '—') ?>
                            </p>
                            <p class="mb-3">
                                <strong>Salary / Stipend:</strong>
                                <?= $offer['salary'] !== null ? htmlspecialchars(number_format((float) $offer['salary'], 2)) . ' €' : 'Not specified' ?>
                            </p>
                            <p class="mb-1"><strong>Description:</strong></p>
                            <div class="p-3 bg-light rounded border">
                                <?= nl2br(htmlspecialchars($offer['description'] ?? 'No description provided.')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>