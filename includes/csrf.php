<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil atau membuat CSRF token per session
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Output hidden input untuk form POST
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

// Memverifikasi CSRF token dari request POST
function verify_csrf_token(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $postToken    = $_POST['csrf_token'] ?? '';

    if (
        !is_string($sessionToken) || $sessionToken === '' ||
        !is_string($postToken) || !hash_equals($sessionToken, $postToken)
    ) {
        http_response_code(403);
        exit('Permintaan ditolak: token CSRF tidak valid. Silakan muat ulang halaman dan coba lagi.');
    }
}
