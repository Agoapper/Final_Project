<?php
// security.php — calqué sur security.go du cours

function send_security_headers(): void
{
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: same-origin");
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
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

// Rate limiter en session (ou fichier/BDD) sur le modèle du limiter du cours
// Mets $maxFails = 3 si tu veux bloquer dès 3 essais ratés (5 dans l'exemple du cours)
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