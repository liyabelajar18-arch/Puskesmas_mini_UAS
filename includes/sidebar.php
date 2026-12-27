<?php
$scriptDir = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseUrl   = (strpos($scriptDir, '/modules/') !== false)
    ? explode('/modules/', $scriptDir)[0]
    : rtrim(dirname($scriptDir), '/');
$baseUrlSafe = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8');

$activeMenu     = $activeMenu ?? 'dashboard';
$pageTitle      = $pageTitle ?? 'Dashboard';
$pageBreadcrumb = $pageBreadcrumb ?? 'Ringkasan Utama';
$userName       = $userName ?? ($_SESSION['nama'] ?? $_SESSION['username'] ?? 'User');
$userRole       = $userRole ?? ucfirst($_SESSION['role'] ?? 'User');
$role           = strtolower($_SESSION['role'] ?? '');
?>
<aside class="sidebar">
    <a href="<?= $baseUrlSafe ?>/modules/dashboard/index.php" class="sidebar-brand">
        <span class="brand-icon"><i class="bi bi-plus-lg"></i></span>
        <span>Puskesmas Mini</span>
    </a>

    <nav class="nav flex-column sidebar-nav">
        <!-- Semua role bisa lihat Dashboard -->
        <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/dashboard/index.php">
            <i class="bi bi-house-door"></i> Dashboard
        </a>

        <!-- Menu khusus Admin -->
        <?php if ($role === 'admin'): ?>
            <!-- Catatan: pastikan modules/master/users.php sudah dibuat -->
            <a class="nav-link <?= $activeMenu === 'pengguna' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/master/users.php">
                <i class="bi bi-people"></i> Kelola Pengguna
            </a>
            <a class="nav-link <?= $activeMenu === 'dokter' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/master/dokter.php">
                <i class="bi bi-person-badge"></i> Data Dokter
            </a>
            <a class="nav-link <?= $activeMenu === 'poli' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/master/poli.php">
                <i class="bi bi-hospital"></i> Data Poli
            </a>
        <?php endif; ?>

        <!-- Admin & Petugas -->
        <?php if (in_array($role, ['admin', 'petugas'], true)): ?>
            <a class="nav-link <?= $activeMenu === 'pasien' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/master/pasien.php">
                <i class="bi bi-person-hearts"></i> Data Pasien
            </a>
            <a class="nav-link <?= $activeMenu === 'pendaftaran' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/transaksi/pendaftaran.php">
                <i class="bi bi-clipboard2-plus"></i> Pendaftaran
            </a>
        <?php endif; ?>

        <!-- Khusus Dokter (tambah 'admin' di dalam array kalau admin juga boleh buka) -->
        <?php if (in_array($role, ['dokter'], true)): ?>
            <a class="nav-link <?= $activeMenu === 'pemeriksaan' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/transaksi/pemeriksaan.php">
                <i class="bi bi-heart-pulse"></i> Pemeriksaan
            </a>
            <a class="nav-link <?= $activeMenu === 'resep' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/transaksi/resep.php">
                <i class="bi bi-capsule"></i> Resep
            </a>
        <?php endif; ?>

        <!-- Semua role bisa lihat Riwayat / Laporan -->
        <a class="nav-link <?= $activeMenu === 'riwayat' ? 'active' : '' ?>" href="<?= $baseUrlSafe ?>/modules/master/riwayat.php">
            <i class="bi bi-file-earmark-text"></i> Riwayat
        </a>
    </nav>

    <div class="sidebar-footer">
        <a class="nav-link text-white d-flex align-items-center gap-2 px-2" href="<?= $baseUrlSafe ?>/logout.php">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </div>
</aside>

<div class="main-wrapper">
    <header class="topbar">
        <div class="small">
            <span class="fw-semibold" style="color: #2B9DE3;"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="text-muted mx-1">/</span>
            <span class="text-muted"><?= htmlspecialchars($pageBreadcrumb, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #E0F2FE; color: #2B9DE3;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="lh-sm">
                    <div class="fw-semibold small"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">Selamat datang, <?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <span class="badge bg-light text-dark border fw-normal px-2 py-1" style="font-size: 0.75rem;">
                Role: <?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
    </header>
    <main class="p-4 flex-grow-1">