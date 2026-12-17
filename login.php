<?php
// login.php
require_once __DIR__ . '/security.php';
include __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

send_security_headers();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$ip = client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !check_body_size()) {
    $error = "Request payload is too large.";
} elseif (isset($_POST['login'])) {
    $retryAfter = login_limiter_blocked($ip, 3, 60);

    if ($retryAfter > 0) {
        $error = "Too many failed attempts. Please wait {$retryAfter} seconds.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = mysqli_prepare($conn, "SELECT id, email, password_hash, role FROM `User` WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $matchedUser = null;
        while ($row = mysqli_fetch_assoc($result)) {
            if (!empty($row['password_hash']) && password_verify($password, $row['password_hash'])) {
                $matchedUser = $row;
                break;
            }
        }

        if ($matchedUser) {
            login_limiter_reset($ip);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $matchedUser['id'];
            $_SESSION['email'] = $matchedUser['email'];
            $_SESSION['role'] = $matchedUser['role'];
            $_SESSION['session_expires'] = time() + 1800;
            header("Location: index.php");
            exit;
        } else {
            login_limiter_fail($ip);
            $error = "Incorrect email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center" style="margin-top: 10vh;">
            <div class="col-md-5">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white text-center">
                        <h5 class="mb-0">Internship Platform Login</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required autofocus>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" name="login" class="btn btn-dark">Login</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="index.php" class="text-decoration-none">Back to home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>