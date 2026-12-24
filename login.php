
<?php
session_start();

require_once __DIR__ . '/config/koneksi.php';

// Jika sudah login, masuk ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi!';
    } else {
        try {
            // Menggunakan koneksi $pdo dari koneksi.php
            $stmt = $pdo->prepare("
                SELECT id_user, nama, username, password, role
                FROM users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                ':username' => $username
            ]);

            $user = $stmt->fetch();

            if (
                $user &&
                password_verify($password, $user['password'])
            ) {
                // Role yang diperbolehkan
                $roles = ['admin', 'dokter', 'petugas'];

                if (!in_array($user['role'], $roles, true)) {
                    $error = 'Role pengguna tidak valid!';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];

                    header('Location: index.php');
                    exit;
                }
            } else {
                $error = 'Username atau password salah!';
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Terjadi kesalahan database: periksa tabel dan kolom users.';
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
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #252532, #45455c);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.wrapper {
    width: 100%;
    max-width: 1000px;
    background: #b9b9d2;
    padding: 25px;
    border-radius: 25px;
}

.title {
    text-align: center;
    color: white;
    font-size: 36px;
    margin-bottom: 20px;
}

.login-box {
    display: grid;
    grid-template-columns: 1fr 1.4fr;
    background: white;
    border-radius: 25px;
    overflow: hidden;
    min-height: 480px;
}

.left {
    background: #c2c8f5;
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
    color: #656bc5;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 27px;
    margin-bottom: 25px;
}

.left h2 {
    margin-bottom: 15px;
}

.left p {
    line-height: 1.7;
}

.medical {
    font-size: 110px;
    text-align: center;
    margin: 30px 0;
}

.right {
    padding: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.form {
    width: 100%;
    max-width: 380px;
}

.form h2 {
    text-align: center;
    margin-bottom: 10px;
    color: #29293b;
}

.subtitle {
    color: #999;
    text-align: center;
    font-size: 13px;
    margin-bottom: 35px;
}

.input-group {
    margin-bottom: 25px;
}

.input-group label {
    display: block;
    color: #777;
    margin-bottom: 8px;
}

.input-group input {
    width: 100%;
    border: none;
    border-bottom: 1px solid #ddd;
    padding: 12px 5px;
    outline: none;
    font-size: 15px;
}

.input-group input:focus {
    border-bottom: 2px solid #656bc5;
}

.login-button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 10px;
    background: #656bc5;
    color: white;
    font-weight: bold;
    letter-spacing: 2px;
    cursor: pointer;
}

.login-button:hover {
    background: #4f55a8;
}

.error {
    background: #ffe1e1;
    color: #b42318;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
}

.footer {
    text-align: center;
    color: #999;
    font-size: 12px;
    margin-top: 25px;
}

@media(max-width: 700px) {
    .login-box {
        grid-template-columns: 1fr;
    }

    .left {
        padding: 25px;
    }

    .medical {
        font-size: 70px;
        margin: 15px;
    }

    .right {
        padding: 30px 20px;
    }
}
</style>
</head>

<body>

<div class="wrapper">

    <h1 class="title">Puskesmas Mini</h1>

    <div class="login-box">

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

                    <div class="input-group">
                        <label>Username</label>
                        <input
                            type="text"
                            name="username"
                            placeholder="Masukkan username"
                            autocomplete="username"
                            required>
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <input
                            type="password"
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
