
<?php
require_once __DIR__ . '/includes/auth_Check.php';

cekLogin();

$nama = $_SESSION['nama'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Puskesmas Mini</title>
</head>
<body>

    <h1>Dashboard Puskesmas Mini</h1>

    <h3>Selamat datang, <?= htmlspecialchars($nama) ?></h3>

    <p>Hak Akses:
        <strong><?= htmlspecialchars(ucfirst($role)) ?></strong>
    </p>

    <hr>

    <?php if ($role === 'admin'): ?>

        <h3>Menu Admin</h3>
        <ul>
            <li>Kelola Pengguna</li>
            <li>Data Dokter</li>
            <li>Data Pasien</li>
            <li>Data Poli</li>
            <li>Laporan</li>
        </ul>

    <?php elseif ($role === 'dokter'): ?>

        <h3>Menu Dokter</h3>
        <ul>
            <li>Data Pasien</li>
            <li>Pemeriksaan</li>
            <li>Riwayat Pemeriksaan</li>
        </ul>

    <?php elseif ($role === 'petugas'): ?>

        <h3>Menu Petugas</h3>
        <ul>
            <li>Pendaftaran Pasien</li>
            <li>Data Pasien</li>
            <li>Data Antrean</li>
        </ul>

    <?php else: ?>

        <p>Role pengguna tidak dikenali.</p>

    <?php endif; ?>

    <hr>

    <a href="logout.php">Logout</a>

</body>
</html>
