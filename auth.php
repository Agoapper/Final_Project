<?php
// auth.php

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

const SESSION_IDLE_TIMEOUT = 1800; // 30 minutes

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "img-src 'self' https://quickchart.io data:; "
        . "script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
        . "style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
        . "frame-ancestors 'none'"
    );
}
send_security_headers();

function destroy_current_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function is_logged_in(): bool
{
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        return false;
    }

    $now = time();
    if (isset($_SESSION['session_expires']) && $now > (int) $_SESSION['session_expires']) {
        destroy_current_session();
        return false;
    }

    $_SESSION['session_expires'] = $now + SESSION_IDLE_TIMEOUT;
    return true;
}

function require_login(string $loginUrl = '../login.php'): void
{
    if (!is_logged_in()) {
        header("Location: " . $loginUrl);
        exit;
    }
}

function is_school(): bool
{
    return is_logged_in() && $_SESSION['role'] === 'school';
}

function is_student(): bool
{
    return is_logged_in() && $_SESSION['role'] === 'student';
}

function is_company(): bool
{
    return is_logged_in() && $_SESSION['role'] === 'company';
}

function require_school(string $loginUrl = '../login.php'): void
{
    require_login($loginUrl);
    if (!is_school()) {
        http_response_code(403);
        die("403 - Access denied. This page is for school staff only.");
    }
}

function require_student(string $loginUrl = '../login.php'): void
{
    require_login($loginUrl);
    if (!is_student()) {
        http_response_code(403);
        die("403 - Access denied. This page is for students only.");
    }
}

function require_company(string $loginUrl = '../login.php'): void
{
    require_login($loginUrl);
    if (!is_company()) {
        http_response_code(403);
        die("403 - Access denied. This page is for companies only.");
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    if (!is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}