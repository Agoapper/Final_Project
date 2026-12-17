<?php
// school/offers.php — review offers submitted by companies and approve / reject them
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

$schoolUserId = (int) $_SESSION['user_id'];

// --- Approve / reject (POST only) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    $reason  = trim($_POST['reason'] ?? '');

    if ($offerId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        flash_set('danger', 'Invalid request.');
        header("Location: offers.php");
        exit;
    }
    if ($action === 'reject' && ($reason === '' || mb_strlen($reason) > 500)) {
        flash_set('danger', 'Please give a reason for the rejection (max 500 characters).');
        header("Location: offers.php#offer-" . $offerId);
        exit;
    }

    mysqli_begin_transaction($conn);
    try {
        // Lock the offer row and make sure it is still waiting for the school
        $stmt = mysqli_prepare(
            $conn,
            "SELECT o.id, o.student_id, c.company_name
             FROM offer o JOIN company c ON o.company_contact = c.id
             WHERE o.id = ? AND o.status = 'pending_school'
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "i", $offerId);
        mysqli_stmt_execute($stmt);
        $offer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$offer) {
            mysqli_rollback($conn);
            flash_set('warning', "Offer #$offerId is not waiting for validation anymore.");
            header("Location: offers.php");
            exit;
        }

        $studentId = (int) $offer['student_id'];
        if ($action === 'approve') {
            $offerStatus   = 'approved';
            $studentStatus = 'approved';
            $note = "Your internship offer at " . $offer['company_name'] . " has been approved by the school.";
        } else {
            $offerStatus   = 'rejected';
            $studentStatus = 'searching'; // student can launch a new request
            $note = "Your internship offer at " . $offer['company_name'] . " was rejected by the school. Reason: " . $reason;
        }

        $stmt = mysqli_prepare($conn, "UPDATE offer SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $offerStatus, $offerId);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE students SET internship_status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $studentStatus, $studentId);
        mysqli_stmt_execute($stmt);

        // Let the student know through the notification table
        $stmt = mysqli_prepare($conn, "INSERT INTO notification (student_id, sent_by, message) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $studentId, $schoolUserId, $note);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);
        flash_set('success', "Offer #$offerId has been " . ($action === 'approve' ? 'approved' : 'rejected') . ".");
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        error_log("offers.php: " . $ex->getMessage());
        flash_set('danger', 'Database error, nothing was changed.');
    }
    header("Location: offers.php");
    exit;
}

// --- List offers (filter by status) ---
$tabs = ['pending_school', 'approved', 'rejected', 'all'];
$tab = $_GET['status'] ?? 'pending_school';
if (!in_array($tab, $tabs, true)) {
    $tab = 'pending_school';
}

$sql = "SELECT o.*, s.name AS student_name, s.year, m.name AS major_name, u.email AS student_email,
               c.company_name, c.contact_name, c.contact_email, c.phone
        FROM offer o
        JOIN students s ON o.student_id = s.id
        JOIN `user` u ON s.user_id = u.id
        LEFT JOIN majors m ON s.major_id = m.id
        JOIN company c ON o.company_contact = c.id";
if ($tab !== 'all') {
    $sql .= " WHERE o.status = ?";
}
$sql .= " ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($tab !== 'all') {
    mysqli_stmt_bind_param($stmt, "s", $tab);
}
mysqli_stmt_execute($stmt);
$offers = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offer Review</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Offer Review</h3>
            <a href="index.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
        </div>

        <?= flash_show() ?>

        <ul class="nav nav-tabs mb-3">
            <?php foreach ($tabs as $t): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === $t ? 'active' : '' ?>" href="offers.php?status=<?= e($t) ?>"><?= e($t) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (mysqli_num_rows($offers) === 0): ?>
            <p class="text-muted">No offers in this list.</p>
        <?php endif; ?>

        <?php while ($o = mysqli_fetch_assoc($offers)): ?>
            <div class="card shadow-sm mb-4" id="offer-<?= (int) $o['id'] ?>">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Offer #<?= (int) $o['id'] ?> - <?= e($o['title'] ?? 'Not completed') ?></h5>
                    <?= status_badge($o['status']) ?>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Student</h6>
                            <p class="mb-1"><strong>Name:</strong> <?= e($o['student_name']) ?></p>
                            <p class="mb-1"><strong>Email:</strong> <?= e($o['student_email']) ?></p>
                            <p class="mb-3"><strong>Major / Year:</strong> <?= e($o['major_name'] ?? '-') ?> / <?= e($o['year'] ?? '-') ?></p>

                            <h6 class="text-muted">Company</h6>
                            <p class="mb-1"><strong>Company:</strong> <?= e($o['company_name']) ?></p>
                            <p class="mb-1"><strong>Contact:</strong> <?= e($o['contact_name']) ?> (<?= e($o['contact_email']) ?>)</p>
                            <p class="mb-3"><strong>Phone:</strong> <?= e($o['phone'] ?? '-') ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Offer details</h6>
                            <p class="mb-1"><strong>Location:</strong> <?= e($o['location'] ?? '-') ?></p>
                            <p class="mb-1"><strong>Period:</strong> <?= e($o['start_date'] ?? '-') ?> to <?= e($o['end_date'] ?? '-') ?></p>
                            <p class="mb-1"><strong>Salary:</strong> <?= $o['salary'] !== null ? e(number_format((float) $o['salary'], 2)) : '-' ?></p>
                            <p class="mb-1"><strong>Submitted:</strong> <?= e($o['created_at']) ?></p>
                            <p class="mb-1"><strong>Description:</strong></p>
                            <p class="border rounded p-2 bg-white"><?= nl2br(e($o['description'] ?? '-')) ?></p>
                        </div>
                    </div>

                    <?php if ($o['status'] === 'pending_school'): ?>
                        <hr>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <form method="POST" action="" onsubmit="return confirm('Approve offer #<?= (int) $o['id'] ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="offer_id" value="<?= (int) $o['id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success w-100">Approve</button>
                                </form>
                            </div>
                            <div class="col-md-8">
                                <form method="POST" action="" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="offer_id" value="<?= (int) $o['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="text" name="reason" class="form-control" maxlength="500" placeholder="Reason for rejection" required>
                                    <button type="submit" class="btn btn-danger">Reject</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
