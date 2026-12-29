<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
cekLogin();
$baseUrl = getBaseUrl();

$pageTitle = 'Dashboard';
$pageBreadcrumb = 'Ringkasan Utama';
$activeMenu = 'dashboard';

$userName = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'User';
$role     = strtolower($_SESSION['role'] ?? '');
$userRole = ucfirst($role);

// Ambil statistik (sesuaikan nama variabel PDO di config/koneksi.php: $pdo atau $conn)
$totalUsers  = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalDokter = $pdo->query("SELECT COUNT(*) FROM dokter")->fetchColumn();
$totalPasien = $pdo->query("SELECT COUNT(*) FROM pasien")->fetchColumn();
$totalPoli   = $pdo->query("SELECT COUNT(*) FROM poli")->fetchColumn();

// Ambil daftar antrean hari ini (maksimal 5 terbaru)
$today = date('Y-m-d');
// Ambil daftar antrean hari ini (maksimal 5 terbaru)
$today = date('Y-m-d');
$stmtAntrean = $pdo->prepare("
    SELECT k.no_antrean, p.nama_pasien, pl.nama_poli, k.status, k.tanggal_kunjungan
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id_pasien
    JOIN dokter d ON k.id_dokter = d.id_dokter
    JOIN poli pl ON d.id_poli = pl.id_poli
    WHERE k.tanggal_kunjungan = ?
    ORDER BY k.no_antrean ASC
    LIMIT 5
");
$stmtAntrean->execute([$today]);
$antreanHariIni = $stmtAntrean->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<!-- Banner Sapaan -->
<div class="card-soft p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1">Selamat Datang Kembali, <?= htmlspecialchars($userName) ?>!</h4>
        <p class="text-muted small mb-0">Sistem Informasi Layanan Klinik & Puskesmas Mini</p>
    </div>
    <div class="text-muted small fw-medium">
        <?= date('l, d F Y') ?>
    </div>
</div>

<!-- 4 Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card-soft p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-dark">Total Pengguna</span>
                <div class="stat-icon-box"><i class="bi bi-people"></i></div>
            </div>
            <h3 class="fw-bold mb-1"><?= htmlspecialchars((string)$totalUsers) ?></h3>
            <span class="text-muted" style="font-size: 0.78rem;">Akun Admin, Dokter, Petugas</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card-soft p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-dark">Data Dokter</span>
                <div class="stat-icon-box"><i class="bi bi-person-badge"></i></div>
            </div>
            <h3 class="fw-bold mb-1"><?= htmlspecialchars((string)$totalDokter) ?> Dokter</h3>
            <span class="text-muted" style="font-size: 0.78rem;">Aktif melayani di semua poli</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card-soft p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-dark">Data Pasien</span>
                <div class="stat-icon-box"><i class="bi bi-person-hearts"></i></div>
            </div>
            <h3 class="fw-bold mb-1"><?= htmlspecialchars((string)$totalPasien) ?> Pasien</h3>
            <span class="text-muted" style="font-size: 0.78rem;">Terdaftar di sistem</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card-soft p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small fw-semibold text-dark">Data Poli</span>
                <div class="stat-icon-box"><i class="bi bi-hospital"></i></div>
            </div>
            <h3 class="fw-bold mb-1"><?= htmlspecialchars((string)$totalPoli) ?> Poli</h3>
            <span class="text-muted" style="font-size: 0.78rem;">Layanan poli tersedia</span>
        </div>
    </div>
</div>

<!-- Tabel Antrean & Menu Cepat -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-soft p-4 h-100">
            <h6 class="fw-bold mb-3">Kunjungan & Antrean Pasien Hari Ini</h6>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-muted small border-bottom">
                            <th>No</th>
                            <th>No. Antrean</th>
                            <th>Nama Pasien</th>
                            <th>Poli</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($antreanHariIni)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada kunjungan pasien hari ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($antreanHariIni as $i => $row):
                                $status = $row['status'];
                                $badgeClass = 'badge-menunggu';
                                if (strtolower($status) === 'diperiksa') $badgeClass = 'badge-diperiksa';
                                elseif (strtolower($status) === 'selesai') $badgeClass = 'badge-selesai';
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-medium"><?= htmlspecialchars($row['no_antrean']) ?></td>
                                <td><?= htmlspecialchars($row['nama_pasien']) ?></td>
                                <td><?= htmlspecialchars($row['nama_poli']) ?></td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 fw-medium <?= $badgeClass ?>">
                                        <?= htmlspecialchars($status) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-soft p-4 h-100">
            <h6 class="fw-bold mb-1">Menu Cepat <?= htmlspecialchars($userRole) ?></h6>
            <p class="text-muted small mb-3">Quick Actions</p>
            <div class="d-flex flex-column gap-2">
    <?php if ($role === 'admin'): ?>
        <a href="<?= $baseUrl ?>/modules/master/pasien.php" class="quick-action-btn">
            <i class="bi bi-person-plus fs-5 text-primary"></i>
            <span>Kelola Data Pasien</span>
        </a>
        <a href="<?= $baseUrl ?>/modules/master/dokter.php" class="quick-action-btn">
            <i class="bi bi-person-badge fs-5 text-primary"></i>
            <span>Input Data Dokter</span>
        </a>
        <a href="<?= $baseUrl ?>/modules/master/poli.php" class="quick-action-btn">
            <i class="bi bi-hospital fs-5 text-primary"></i>
            <span>Kelola Data Poli</span>
        </a>
        <a href="<?= $baseUrl ?>/modules/master/riwayat.php" class="quick-action-btn">
            <i class="bi bi-file-earmark-text fs-5 text-primary"></i>
            <span>Lihat Laporan Kunjungan</span>
        </a>

    <?php elseif ($role === 'dokter'): ?>
        <a href="<?= $baseUrl ?>/modules/transaksi/pemeriksaan.php" class="quick-action-btn">
            <i class="bi bi-heart-pulse fs-5 text-primary"></i>
            <span>Mulai Pemeriksaan</span>
        </a>
        <a href="<?= $baseUrl ?>/modules/transaksi/resep.php" class="quick-action-btn">
            <i class="bi bi-capsule fs-5 text-primary"></i>
            <span>Buat Resep Obat</span>
        </a>
        <a href="<?= $baseUrl ?>/modules/master/riwayat.php" class="quick-action-btn">
            <i class="bi bi-clock-history fs-5 text-primary"></i>
            <span>Riwayat Pemeriksaan</span>
        </a>

    <?php elseif ($role === 'petugas'): ?>
        <a href="<?= $baseUrl ?>/modules/transaksi/pendaftaran.php" class="quick-action-btn">
            <i class="bi bi-clipboard-plus fs-5 text-primary"></i>
            <span>Pendaftaran & Antrean</span>
        </a>
        <a href="<?= $baseUrl ?>/modules/master/pasien.php" class="quick-action-btn">
            <i class="bi bi-person-plus fs-5 text-primary"></i>
            <span>Data Pasien</span>
        </a>
    <?php endif; ?>
</div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>