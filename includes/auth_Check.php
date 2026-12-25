
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa apakah pengguna sudah login
function cekLogin(): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: /Puskesmas_mini_UAS/login.php');
        exit;
    }
}

// Memeriksa hak akses pengguna
function cekRole(array $roleDiizinkan): void
{
    cekLogin();

    $role = strtolower($_SESSION['role'] ?? '');

    if (!in_array($role, $roleDiizinkan, true)) {
        http_response_code(403);

        exit('
            <h2>Akses Ditolak!</h2>
            <p>Anda tidak memiliki hak akses ke halaman ini.</p>
            <a href="/Puskesmas_mini_UAS/index.php">
                Kembali ke Dashboard
            </a>
        ');
    }
}
?>