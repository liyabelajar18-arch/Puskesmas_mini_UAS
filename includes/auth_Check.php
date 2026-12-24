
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

    $role = $_SESSION['role'] ?? '';

    if (!in_array($role, $roleDiizinkan, true)) {
        http_response_code(403);

        echo '
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Akses Ditolak</title>
            <style>
                body {
                    font-family: Arial;
                    background: #f2f2fa;
                    text-align: center;
                    padding: 100px 20px;
                }
                .box {
                    background: white;
                    padding: 35px;
                    border-radius: 15px;
                    display: inline-block;
                }
                h2 { color: #dc5555; }
                a {
                    display: inline-block;
                    padding: 12px 20px;
                    background: #656bc5;
                    color: white;
                    text-decoration: none;
                    border-radius: 8px;
                }
            </style>
        </head>
        <body>
            <div class="box">
                <h2>403 - Akses Ditolak!</h2>
                <p>Maaf, Anda tidak memiliki hak akses ke halaman ini.</p>
                <a href="/Puskesmas_mini_UAS/index.php">
                    Kembali ke Dashboard
                </a>
            </div>
        </body>
        </html>
        ';

        exit;
    }
}
