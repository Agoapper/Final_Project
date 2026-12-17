<?php
// security.php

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
        . "script-src 'self' https://cdn.jsdelivr.net https://quickchart.io 'unsafe-inline'; "
        . "style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
        . "frame-ancestors 'none'"
    );
}

function check_body_size(int $maxBytes = 1048576): bool
{
    if (isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > $maxBytes) {
        http_response_code(413);
        return false;
    }
    return true;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function login_limiter_blocked(string $ip, int $maxFails = 3, int $windowSeconds = 60): int
{
    $now = time();
    $fails = $_SESSION['login_fails'][$ip] ?? [];
    $recent = array_values(array_filter(
        $fails,
        fn($t) => is_int($t) && ($now - $t) < $windowSeconds
    ));
    $_SESSION['login_fails'][$ip] = $recent;

    if (count($recent) < $maxFails) {
        return 0;
    }
    return max(1, ($recent[0] + $windowSeconds) - $now);
}

function login_limiter_fail(string $ip): void
{
    $_SESSION['login_fails'][$ip][] = time();
}

function login_limiter_reset(string $ip): void
{
    unset($_SESSION['login_fails'][$ip]);
}