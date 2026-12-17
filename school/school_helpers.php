<?php
// school/school_helpers.php — shared helpers for every school page
// Include AFTER ../auth.php and ../config.php

// --- Access control: must be logged in AND have the school role ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
require_school(); // 403 for students/companies

// Basic security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");

// Allowed internship statuses (whitelist used for filters and validation)
const STUDENT_STATUSES = ['searching', 'pending_company', 'pending_school', 'approved'];

// --- CSRF protection for every POST form ---
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}


function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        die("400 - Invalid request (CSRF token mismatch). Please go back and try again.");
    }
}

// Short escape helper
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Badge colour for a status
function status_badge(string $status): string
{
    $map = [
        'searching'       => 'bg-secondary',
        'pending_company' => 'bg-warning text-dark',
        'pending_school'  => 'bg-info text-dark',
        'approved'        => 'bg-success',
        'rejected'        => 'bg-danger',
    ];
    $class = $map[$status] ?? 'bg-light text-dark';
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

// Flash messages (survive the redirect after a POST)
function flash_set(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function flash_show(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
    return '<div class="alert alert-' . $type . '">' . e($f['text']) . '</div>';
}
