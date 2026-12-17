<?php
// school/index.php — School dashboard
include '../auth.php';
include '../config.php';
require_once 'school_helpers.php';

// --- Totals per status ---
$counts = array_fill_keys(STUDENT_STATUSES, 0);
$total = 0;
$res = mysqli_query($conn, "SELECT internship_status, COUNT(*) AS n FROM students GROUP BY internship_status");
while ($row = mysqli_fetch_assoc($res)) {
    if (isset($counts[$row['internship_status']])) {
        $counts[$row['internship_status']] = (int) $row['n'];
    }
    $total += (int) $row['n'];
}

// --- Progress grouped by major (for the chart) ---
$byMajor = []; // [major => [status => n]]
$res = mysqli_query(
    $conn,
    "SELECT COALESCE(m.name, 'No major') AS major, s.internship_status, COUNT(*) AS n
     FROM students s
     LEFT JOIN majors m ON s.major_id = m.id
     GROUP BY major, s.internship_status
     ORDER BY major"
);
while ($row = mysqli_fetch_assoc($res)) {
    $major = $row['major'];
    if (!isset($byMajor[$major])) {
        $byMajor[$major] = array_fill_keys(STUDENT_STATUSES, 0);
    }
    if (isset($byMajor[$major][$row['internship_status']])) {
        $byMajor[$major][$row['internship_status']] = (int) $row['n'];
    }
}

// --- Build the QuickChart URL (external chart API, returns a PNG) ---
$chartUrl = null;
if (!empty($byMajor)) {
    $colors = [
        'searching'       => '#6c757d',
        'pending_company' => '#ffc107',
        'pending_school'  => '#0dcaf0',
        'approved'        => '#198754',
    ];
    $datasets = [];
    foreach (STUDENT_STATUSES as $status) {
        $datasets[] = [
            'label'           => $status,
            'backgroundColor' => $colors[$status],
            'data'            => array_map(fn($m) => $m[$status], array_values($byMajor)),
        ];
    }
    $chartConfig = [
        'type'    => 'bar',
        'data'    => ['labels' => array_keys($byMajor), 'datasets' => $datasets],
        'options' => [
            'title'  => ['display' => true, 'text' => 'Internship progress by major'],
            'scales' => [
                'xAxes' => [['stacked' => true]],
                'yAxes' => [['stacked' => true, 'ticks' => ['beginAtZero' => true, 'precision' => 0]]],
            ],
        ],
    ];
    $chartUrl = 'https://quickchart.io/chart?w=800&h=350&bkg=white&c=' . urlencode(json_encode($chartConfig));
}

// --- Offers waiting for school validation ---
$pendingOffers = mysqli_query(
    $conn,
    "SELECT o.id, o.title, o.created_at, s.name AS student_name, c.company_name
     FROM offer o
     JOIN students s ON o.student_id = s.id
     LEFT JOIN company c ON o.company_contact = c.id
     WHERE o.status = 'pending_school'
     ORDER BY o.created_at ASC
     LIMIT 5"
);

// --- Recent users for quick edit / delete ---
$recentUsers = mysqli_query(
    $conn,
    "SELECT u.id, u.email, u.role, s.name AS student_name
     FROM `User` u
     LEFT JOIN students s ON s.user_id = u.id
     ORDER BY u.id DESC
     LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../navbar.php'; ?>

    <div class="container mt-4">
        <?= flash_show() ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Overview</h5>
            </div>
            <div class="card-body">
                <table class="table table-bordered text-center align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Total students</th>
                            <?php foreach (STUDENT_STATUSES as $s): ?>
                                <th><?= e($s) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fs-5">
                            <td><?= $total ?></td>
                            <?php foreach (STUDENT_STATUSES as $s): ?>
                                <td>
                                    <a href="students.php?status=<?= e($s) ?>" class="text-decoration-none">
                                        <?= $counts[$s] ?>
                                    </a>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Progress by Major</h5>
            </div>
            <div class="card-body text-center">
                <?php if ($chartUrl): ?>
                    <img src="<?= e($chartUrl) ?>" alt="Internship progress by major" class="img-fluid">
                <?php else: ?>
                    <p class="text-muted mb-0">No student data yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Offers Waiting for Validation</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($pendingOffers) > 0): ?>
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Offer ID</th>
                                <th>Student</th>
                                <th>Company</th>
                                <th>Title</th>
                                <th>Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($o = mysqli_fetch_assoc($pendingOffers)): ?>
                                <tr>
                                    <td><a href="offers.php#offer-<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
                                    <td><?= e($o['student_name']) ?></td>
                                    <td><?= e($o['company_name'] ?? '-') ?></td>
                                    <td><?= e($o['title'] ?? '-') ?></td>
                                    <td><?= e($o['created_at']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted mb-0">No offers waiting for validation.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3 d-md-flex flex-wrap">
                    <a href="students.php" class="btn btn-secondary text-white btn-lg flex-fill">Manage students</a>
                    <a href="offers.php" class="btn btn-secondary text-white btn-lg flex-fill">Review offers</a>
                    <a href="notifications.php" class="btn btn-secondary text-white btn-lg flex-fill">Send reminders</a>
                    <a href="create_user.php" class="btn btn-success text-white btn-lg flex-fill">Add user</a>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Users</h5>
                <a href="create_user.php" class="btn btn-sm btn-success">+ Add user</a>
            </div>
            <div class="card-body">
                <?php if ($recentUsers && mysqli_num_rows($recentUsers) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Student name</th>
                                    <th style="width: 180px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($u = mysqli_fetch_assoc($recentUsers)): ?>
                                    <tr>
                                        <td>#<?= (int) $u['id'] ?></td>
                                        <td><?= e($u['email']) ?></td>
                                        <td><span class="badge bg-secondary"><?= e($u['role']) ?></span></td>
                                        <td><?= e($u['student_name'] ?? '-') ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="edit_user.php?id=<?= (int) $u['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                                <?php if ((int) $u['id'] !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                                                    <form method="POST" action="delete_user.php" class="m-0"
                                                          onsubmit="return confirm('Delete user #<?= (int) $u['id'] ?>?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No users found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>