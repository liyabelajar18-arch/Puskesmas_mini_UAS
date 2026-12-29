<?php
session_start();

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/csrf.php';

// Jika sudah login, masuk ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: modules/dashboard/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi!';
    } else {
        try {

            // Mengambil data pengguna dari tabel users
            $stmt = $pdo->prepare("
                SELECT id, nama_lengkap, username, password, role
                FROM users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                ':username' => $username
            ]);

            $user = $stmt->fetch();

            // Memeriksa username dan password
            if ($user && password_verify($password, $user['password'])) {

                // Daftar hak akses
                $roles = ['admin', 'dokter', 'petugas'];

                $role = strtolower(trim($user['role']));

                // Memeriksa role pengguna
                if (!in_array($role, $roles, true)) {

                    $error = 'Role pengguna tidak valid!';
                } else {

                    // Membuat session baru
                    session_regenerate_id(true);

                    // Menyimpan data pengguna ke session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['nama'] = $user['nama_lengkap'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $role;

                    // Masuk ke dashboard
                    header('Location: index.php');
                    exit;
                }
            } else {
                $error = 'Username atau password salah!';
            }
        } catch (PDOException $e) {

            // Mencatat kesalahan untuk pemeriksaan
            error_log($e->getMessage());

            $error = 'Terjadi kesalahan database. Periksa tabel users.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Puskesmas Mini</title>

    <style>
        /* RESET */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #ffffff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        /* WRAPPER */
        .wrapper {
            width: 100%;
            max-width: 1000px;
            background: transparent;
            padding: 0px;
            border-radius: 0px;
        }

        .title {
            text-align: center;
            color: white;
            font-size: clamp(24px, 4vw, 36px);
            margin-bottom: 20px;
        }

        /* LOGIN BOX */
        .login-box {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            min-height: 480px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        /* BAGIAN KIRI */
        .left {
            background: #50c5ff;
            color: white;
            padding: 45px 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .logo {
            width: 50px;
            height: 50px;
            background: white;
            color: #50c5ff;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 27px;
            margin-bottom: 25px;
            flex-shrink: 0;
        }

        .left h2 {
            font-size: 25px;
            margin-bottom: 15px;
        }

        .left p {
            font-size: 14px;
            line-height: 1.7;
        }

        .medical {
            font-size: clamp(65px, 10vw, 110px);
            text-align: center;
            margin: 30px 0;
        }

        /* BAGIAN KANAN */
        .right {
            padding: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
        }

        .form {
            width: 100%;
            max-width: 380px;
        }

        .form h2 {
            text-align: center;
            margin-bottom: 10px;
            color: #29293b;
            font-size: 26px;
        }

        .subtitle {
            color: #999;
            text-align: center;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 35px;
        }

        /* INPUT */
        .input-group {
            margin-bottom: 25px;
        }

        .input-group label {
            display: block;
            color: #777;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .input-group input {
            width: 100%;
            border: none;
            border-bottom: 1px solid #ddd;
            padding: 12px 5px;
            outline: none;
            font-size: 15px;
            background: transparent;
        }

        .input-group input:focus {
            border-bottom: 2px solid #50c5ff;
        }

        /* BUTTON */
        .login-button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: #50c5ff;
            color: white;
            font-weight: bold;
            font-size: 15px;
            letter-spacing: 2px;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-button:hover {
            background: #50c5ff;
        }

        /* ERROR */
        .error {
            background: #ffe1e1;
            color: #b42318;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.5;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            color: #999;
            font-size: 12px;
            margin-top: 25px;
        }

        /* TABLET */
        @media screen and (max-width: 900px) {

            body {
                padding: 20px;
            }

            .wrapper {
                max-width: 750px;
            }

            .login-box {
                grid-template-columns: 1fr 1.2fr;
            }

            .left {
                padding: 35px 22px;
            }

            .right {
                padding: 30px;
            }

        }

        /* HP */
        @media screen and (max-width: 700px) {

            body {
                padding: 15px;
                align-items: center;
            }

            .wrapper {
                padding: 15px;
                border-radius: 18px;
            }

            .title {
                margin-bottom: 15px;
            }

            .login-box {
                grid-template-columns: 1fr;
                min-height: auto;
                border-radius: 18px;
            }

            .left {
                padding: 25px 22px;
                text-align: center;
                align-items: center;
            }

            .logo {
                margin-bottom: 15px;
            }

            .left h2 {
                font-size: 21px;
            }

            .left p {
                font-size: 13px;
            }

            .medical {
                font-size: 65px;
                margin: 15px 0;
            }

            .right {
                padding: 30px 22px;
            }

            .form {
                max-width: 100%;
            }

            .form h2 {
                font-size: 23px;
            }

            .subtitle {
                margin-bottom: 25px;
            }

            .input-group {
                margin-bottom: 20px;
            }

        }

        /* HP KECIL */
        @media screen and (max-width: 380px) {

            body {
                padding: 10px;
            }

            .wrapper {
                padding: 10px;
            }

            .left {
                padding: 22px 15px;
            }

            .right {
                padding: 25px 15px;
            }

            .title {
                font-size: 23px;
            }

            .form h2 {
                font-size: 21px;
            }

            .login-button {
                padding: 12px;
            }

        }

        /* LAYAR PENDEK */
        @media screen and (max-height: 650px) and (min-width: 701px) {

            body {
                align-items: flex-start;
            }

            .wrapper {
                margin: 15px auto;
            }

            .login-box {
                min-height: 420px;
            }

        }
    </style>
</head>

<body>

    <div class="wrapper">

        <h1 class="title">Puskesmas Mini</h1>

        <div class="login-box">

            <!-- BAGIAN KIRI -->
            <div class="left">

                <div class="logo">✚</div>

                <h2>Selamat Datang!</h2>

                <p>
                    Kami hadir memberikan pelayanan kesehatan
                    yang mudah, cepat, dan nyaman.
                </p>

                <div class="medical">🩺</div>

                <p>Sistem Layanan Klinik / Puskesmas Mini</p>

            </div>

            <!-- BAGIAN KANAN -->
            <div class="right">

                <div class="form">

                    <h2>Login Akun</h2>

                    <p class="subtitle">
                        Silakan masuk menggunakan akun Anda
                    </p>

                    <?php if ($error !== ''): ?>

                        <div class="error">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>

                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="input-group">

                            <label for="username">Username</label>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="Masukkan username"
                                autocomplete="username"
                                required>

                        </div>

                        <div class="input-group">

                            <label for="password">Password</label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required>

                        </div>

                        <button type="submit" class="login-button">
                            LOGIN
                        </button>

                    </form>

                    <div class="footer">
                        Admin • Dokter • Petugas
                    </div>

                </div>

            </div>

        </div>

    </div>

</body>

</html>