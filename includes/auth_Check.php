<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
    ]);
    session_start();
}

// Ambil base URL proyek secara dinamis (aman untuk Puskesmas_mini maupun Puskesmas_mini_UAS)
function getBaseUrl(): string
{
    $scriptDir = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (strpos($scriptDir, '/modules/') !== false) {
        return rtrim(explode('/modules/', $scriptDir)[0], '/');
    }

    $dir = rtrim(dirname($scriptDir), '/');
    return ($dir === '.' || $dir === '') ? '' : $dir;
}

// Memeriksa apakah pengguna sudah login
function cekLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . getBaseUrl() . '/login.php');
        exit;
    }
}

// Memeriksa hak akses pengguna berdasarkan daftar role
function cekRole(array $allowedRoles): void
{
    cekLogin();

    $userRole = strtolower(trim((string)($_SESSION['role'] ?? '')));
    $allowed  = array_map(
        static fn($role): string => strtolower(trim((string)$role)),
        $allowedRoles
    );

    if (!in_array($userRole, $allowed, true)) {
        header('Location: ' . getBaseUrl() . '/modules/dashboard/index.php?error=akses_ditolak');
        exit;
    }
}