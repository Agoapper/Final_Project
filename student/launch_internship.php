<?php
// student/launch_internship.php
include '../auth.php';
include '../config.php';
require_once '../API/mail_config.php';
require_once '../API/brevo_mail.php';

if (!isset($_SESSION['user_id']) || !is_student()) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$message = "";

$stmtStudent = mysqli_prepare(
    $conn,
    "SELECT s.id, s.name, s.major_id, s.year, u.email
     FROM students s
     JOIN `user` u ON s.user_id = u.id
     WHERE s.user_id = ?"
);
mysqli_stmt_bind_param($stmtStudent, "i", $userId);
mysqli_stmt_execute($stmtStudent);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStudent));

$majorsRes = mysqli_query($conn, "SELECT id, name FROM majors ORDER BY name");

$activeOffer = null;
if ($student) {
    $studentId = (int) $student['id'];
    $stmtCheck = mysqli_prepare(
        $conn,
        "SELECT o.id, o.status, o.created_at, c.company_name, c.contact_name, c.contact_email
         FROM offer o
         LEFT JOIN company c ON o.company_contact = c.id
         WHERE o.student_id = ? AND o.status NOT IN ('rejected', 'cancelled', 'completed')
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtCheck, "i", $studentId);
    mysqli_stmt_execute($stmtCheck);
    $activeOffer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck));
}

if (isset($_POST['launch_internship']) && !$activeOffer) {
    $name = trim($_POST['name']);
    $majorId = (int) $_POST['major_id'];
    $year = (int) $_POST['year'];

    $companyName = trim($_POST['company_name']);
    $contactName = trim($_POST['contact_name']);
    $contactEmail = trim($_POST['contact_email']);
    $phone = trim($_POST['phone']);
    $phoneVal = ($phone !== "") ? $phone : null;

    if (
        $name === "" || $majorId <= 0 || $year <= 0 ||
        $companyName === "" || $contactName === "" || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)
    ) {
        $message = "<div class='alert alert-danger'>Please fill in all required personal and company contact fields with a valid email.</div>";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $studentStatus = 'pending_company';

            if ($student) {
                $studentId = (int) $student['id'];
                $stmtUpd = mysqli_prepare(
                    $conn,
                    "UPDATE students SET name = ?, major_id = ?, year = ?, internship_status = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmtUpd, "siisi", $name, $majorId, $year, $studentStatus, $studentId);
                mysqli_stmt_execute($stmtUpd);
            } else {
                $stmtInsStudent = mysqli_prepare(
                    $conn,
                    "INSERT INTO students (user_id, name, major_id, year, internship_status) VALUES (?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmtInsStudent, "isiis", $userId, $name, $majorId, $year, $studentStatus);
                mysqli_stmt_execute($stmtInsStudent);
                $studentId = (int) mysqli_insert_id($conn);
            }

            $stmtFindCompany = mysqli_prepare(
                $conn,
                "SELECT id FROM company WHERE contact_email = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmtFindCompany, "s", $contactEmail);
            mysqli_stmt_execute($stmtFindCompany);
            $existingCompany = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtFindCompany));

            if ($existingCompany) {
                $companyId = (int) $existingCompany['id'];
            } else {
                $stmtCompany = mysqli_prepare(
                    $conn,
                    "INSERT INTO company (company_name, contact_name, contact_email, phone) VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmtCompany, "ssss", $companyName, $contactName, $contactEmail, $phoneVal);
                mysqli_stmt_execute($stmtCompany);
                $companyId = (int) mysqli_insert_id($conn);
            }

            $initialStatus = 'pending_company';
            $stmtOffer = mysqli_prepare(
                $conn,
                "INSERT INTO offer (student_id, company_contact, status) VALUES (?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtOffer, "iis", $studentId, $companyId, $initialStatus);
            mysqli_stmt_execute($stmtOffer);
            $offerId = (int) mysqli_insert_id($conn);

            $tempPassword = bin2hex(random_bytes(5));
            $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);
            $companyRole  = 'company';

            $stmtInsUser = mysqli_prepare(
                $conn,
                "INSERT INTO `User` (email, password_hash, role) VALUES (?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtInsUser, "sss", $contactEmail, $passwordHash, $companyRole);
            mysqli_stmt_execute($stmtInsUser);
            $companyUserId = (int) mysqli_insert_id($conn);

            $stmtLinkOffer = mysqli_prepare(
                $conn,
                "UPDATE offer SET company_user = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmtLinkOffer, "ii", $companyUserId, $offerId);
            mysqli_stmt_execute($stmtLinkOffer);

            mysqli_commit($conn);

            $tempPassword = bin2hex(random_bytes(5));
            $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);
            $companyRole  = 'company';

            $stmtInsUser = mysqli_prepare(
                $conn,
                "INSERT INTO `User` (email, password_hash, role) VALUES (?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmtInsUser, "sss", $contactEmail, $passwordHash, $companyRole);
            mysqli_stmt_execute($stmtInsUser);
            $companyUserId = (int) mysqli_insert_id($conn);

            $stmtLinkOffer = mysqli_prepare(
                $conn,
                "UPDATE offer SET company_user = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmtLinkOffer, "ii", $companyUserId, $offerId);
            mysqli_stmt_execute($stmtLinkOffer);

            mysqli_commit($conn);

            require_once '../notifications.php';

            $notifMsg = "Student {$name} started an internship process with {$companyName}.";
            notify_all_schools($conn, (int) $userId, $notifMsg, (int) $studentId, (int) $offerId);

            $schoolName = "ITS";
            $loginUrl   = "http://localhost/internship_platform/login.php";

            $subject = "Internship Agreement Request - " . $name . ".";
            $body    = "Dear " . $contactName . ",\n\n"
                     . "In order to finalize the internship procedure at " . $companyName . ", " . $name . " has initiated an internship agreement request on their school's platform (" . $schoolName . ").\n\n"
                     . "Please find below the link to access the platform, along with your login email and temporary password:\n"
                     . "- Login link: " . $loginUrl . "\n"
                     . "- Login email: " . $contactEmail . "\n"
                     . "- Temporary password: " . $tempPassword . "\n\n"
                     . "Once logged in, please complete the following internship offer details as soon as possible:\n"
                     . "- Job title\n"
                     . "- Job description / responsibilities\n"
                     . "- Internship location\n"
                     . "- Start and end dates\n"
                     . "- Stipend / salary (if applicable)\n\n"
                     . "Best regards,\n"
                     . "Internship Management Platform - " . $schoolName;

            $mailer = new BrevoMailer(BREVO_API_KEY, MAIL_SENDER_EMAIL, MAIL_SENDER_NAME);
            $mailResult = $mailer->send(
                $contactEmail,
                $contactName,
                $subject,
                $body,
                $student['email'] ?? null
            );

            if ($mailResult['ok']) {
                $message = "<div class='alert alert-success'>Internship request (#" . $offerId . ") created and email sent to <strong>"
                         . htmlspecialchars($contactEmail) . "</strong>.</div>";
            } else {
                $message = "<div class='alert alert-warning'>Internship request (#" . $offerId . ") created for <strong>"
                         . htmlspecialchars($companyName) . " (" . htmlspecialchars($contactEmail) . ")</strong>, "
                         . "but email could not be sent (" . htmlspecialchars($mailResult['error'] ?? 'unknown error') . "). "
                         . "Login link: <a href='" . htmlspecialchars($loginUrl) . "'>"
                         . htmlspecialchars($loginUrl) . "</a></div>";
            }

            $activeOffer = [
                'id' => $offerId,
                'company_name' => $companyName,
                'contact_name' => $contactName,
                'contact_email' => $contactEmail,
                'status' => $initialStatus
            ];
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = "<div class='alert alert-danger'>Database error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Launch Internship Process</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Launch Internship Process</h3>
            <a href="Student_index.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
        </div>

        <?= $message ?>

        <?php if ($activeOffer): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Active Internship Request</h5>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>Offer ID:</strong> #<?= (int) $activeOffer['id'] ?></p>
                    <p class="mb-1"><strong>Company:</strong> <?= htmlspecialchars($activeOffer['company_name'] ?? '') ?></p>
                    <p class="mb-1">
                        <strong>Contact:</strong>
                        <?= htmlspecialchars(($activeOffer['contact_name'] ?? '') . ' (' . ($activeOffer['contact_email'] ?? '') . ')') ?>
                    </p>
                    <p class="mb-3">
                        <strong>Status:</strong>
                        <span class="badge bg-secondary"><?= htmlspecialchars($activeOffer['status']) ?></span>
                    </p>
                    <p class="text-muted mb-3">
                        You already have an active internship request. You cannot start a new one unless this request is rejected or cancelled.
                    </p>
                    <a href="progress.php" class="btn btn-secondary">View Progress</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Step 1: Your Information & Company Contact</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <h6 class="text-muted mb-3">Your Personal Information</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-5">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" name="name" id="name" class="form-control"
                                       value="<?= htmlspecialchars($student['name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="major_id" class="form-label">Major *</label>
                                <select name="major_id" id="major_id" class="form-select" required>
                                    <option value="">-- Select major --</option>
                                    <?php while ($m = mysqli_fetch_assoc($majorsRes)): ?>
                                        <option value="<?= (int) $m['id'] ?>"
                                            <?= (isset($student['major_id']) && (int) $student['major_id'] === (int) $m['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($m['name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="year" class="form-label">Year *</label>
                                <input type="number" name="year" id="year" class="form-control" min="1" max="5"
                                       value="<?= htmlspecialchars((string) ($student['year'] ?? '')) ?>" required>
                            </div>
                        </div>

                        <h6 class="text-muted mb-3">Company Contact Details</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="company_name" class="form-label">Company Name *</label>
                                <input type="text" name="company_name" id="company_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="contact_name" class="form-label">Contact Person Name *</label>
                                <input type="text" name="contact_name" id="contact_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="contact_email" class="form-label">Contact Email *</label>
                                <input type="email" name="contact_email" id="contact_email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Contact Phone (optional)</label>
                                <input type="text" name="phone" id="phone" class="form-control">
                            </div>
                        </div>

                        <button type="submit" name="launch_internship" class="btn btn-secondary btn-lg">
                            Launch Internship Request
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>