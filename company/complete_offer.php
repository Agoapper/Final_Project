
<?php
require_once '../auth.php';
require_once '../config.php';
require_once 'geocode.php';

if (!isset($_SESSION['user_id']) || !is_company()) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$offer = null;

$offerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$offerId) {
    http_response_code(400);
    exit("Invalid offer ID.");
}

// Fetch only an offer belonging to this company
$stmt = mysqli_prepare(
    $conn,
    "SELECT o.id, o.student_id, o.title, o.description,
            o.location, o.start_date, o.end_date, o.salary,
            o.status, s.name AS student_name
     FROM offer o
     JOIN students s ON s.id = o.student_id
     LEFT JOIN company c ON o.company_contact = c.id
     WHERE o.id = ? AND o.company_user = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "ii", $offerId, $userId);
mysqli_stmt_execute($stmt);
$offer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$offer) {
    http_response_code(404);
    exit("Offer not found or you are not authorized to edit it.");
}

if (!in_array($offer['status'], ['pending_company', 'pending_school'], true)) {
    exit("This offer can no longer be edited.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        exit("Invalid request token.");
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $salaryInput = trim($_POST['salary'] ?? '');

    $salary = $salaryInput === '' ? null : $salaryInput;
    $today = date('Y-m-d');

    if ($title === '' || $description === '' || $location === ''
        || $startDate === '' || $endDate === '') {
        $message = "Please complete all required fields.";
    } elseif (strtotime($startDate) === false ||
            strtotime($endDate) === false) {
        $message = "Please enter valid dates.";
    } elseif ($startDate <= $today) {
        $message = "Start date must be after today.";
    } elseif ($startDate > $endDate) {
        $message = "End date must be after start date.";
    } elseif ($salary !== null &&
            (!is_numeric($salary) || $salary < 0 || $salary > 99999999.99)) {
        $message = "Please enter a valid non-negative salary.";
    } else {
    $geo = geocodeAddress($location);

    if ($geo === false) {
        $message = "Location could not be verified. Please enter a valid address.";
    } else {
        $location = $geo['address'];
        $latitude = $geo['latitude'];
        $longitude = $geo['longitude'];

        mysqli_begin_transaction($conn);
        try {
            $newStatus = 'pending_school';


    $update = mysqli_prepare(
                $conn,
                "UPDATE offer
                 SET title = ?, description = ?, location = ?,
                     start_date = ?, end_date = ?, salary = ?,
                     status = ?, latitude = ?, longitude = ?
                 WHERE id = ?
                   AND company_user = ?
                   AND status IN ('pending_company', 'pending_school')"
            );

            if (!$update) {
                throw new Exception("Prepare offer failed: " . mysqli_error($conn));
            }


           
    mysqli_stmt_bind_param(
    $update,
    "sssssssddii",
    $title,
    $description,
    $location,
    $startDate,
    $endDate,
    $salary,
    $newStatus,
    $latitude,
    $longitude,
    $offerId,
    $userId
);


            mysqli_stmt_execute($update);

            if (mysqli_stmt_affected_rows($update) < 0) {
                throw new Exception("Offer update failed.");
            }

            $studentId = (int) $offer['student_id'];

            $studentUpdate = mysqli_prepare($conn,
                "UPDATE students SET internship_status = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $studentUpdate, "si", $newStatus, $studentId
            );
            mysqli_stmt_execute($studentUpdate);

            mysqli_commit($conn);

            header("Location: index.php?success=1");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $stmtErr = mysqli_stmt_error($update) ?: mysqli_stmt_error($studentUpdate);
            $message = "Could not save offer: " . htmlspecialchars($e->getMessage() . ($stmtErr ? " | SQL: " . $stmtErr : ""));
        }
    }

    $offer['title'] = $title;
    $offer['description'] = $description;
    $offer['location'] = $location;
    $offer['start_date'] = $startDate;
    $offer['end_date'] = $endDate;
    $offer['salary'] = $salary;
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete Internship Offer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:750px">

        <div class="card-header bg-dark text-white">
            <h4 class="mb-0">Complete Internship Offer</h4>
        </div>

        <div class="card-body">

            <p><strong>Student:</strong>
                <?= htmlspecialchars($offer['student_name']) ?>
            </p>

            <p><strong>Current status:</strong>
                <?= htmlspecialchars($offer['status']) ?>
            </p>

            <?php if ($message): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="mb-3">
                    <label class="form-label">Internship Title *</label>
                    <input type="text" name="title" class="form-control"
                           maxlength="150"
                           value="<?= htmlspecialchars($offer['title'] ?? '') ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description *</label>
                    <textarea name="description" class="form-control"
                              rows="4" required><?= htmlspecialchars($offer['description'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Location *</label>
                    <input type="text" name="location" class="form-control"
                           value="<?= htmlspecialchars($offer['location'] ?? '') ?>"
                           required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Start Date *</label>
                        <input type="date" name="start_date"
                               class="form-control"
                               value="<?= htmlspecialchars($offer['start_date'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">End Date *</label>
                        <input type="date" name="end_date"
                               class="form-control"
                               value="<?= htmlspecialchars($offer['end_date'] ?? '') ?>"
                               required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Salary / Stipend</label>
                    <input type="number" name="salary" class="form-control"
                           min="0" max="99999999.99" step="0.01"
                           value="<?= htmlspecialchars($offer['salary'] ?? '') ?>">
                </div>

                <button type="submit" class="btn btn-dark w-100">
                    Submit Offer to School
                </button>

                <a href="index.php"
                   class="btn btn-outline-secondary w-100 mt-2">
                    Back to Dashboard
                </a>

            </form>

        </div>
    </div>
</div>

</body>
</html>
