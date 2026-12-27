
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa apakah pengguna sudah login
function cekLogin(): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: /Puskesmas_mini/login.php');
        exit;
    }
}

// Memeriksa hak akses pengguna
function cekRole(array $allowedRoles) {
    cekLogin(); // Pastikan sudah login dulu
    $userRole = strtolower($_SESSION['role'] ?? '');

    if (!in_array($userRole, $allowedRoles, true)) {
        // Jika tidak punya akses, kembalikan ke dashboard
        header('Location: /Puskesmas_mini/modules/dashboard/index.php?error=akses_ditolak');
        exit;
    }
}
?>