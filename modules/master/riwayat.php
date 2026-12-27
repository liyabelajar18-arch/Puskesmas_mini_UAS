<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
cekLogin();
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Riwayat Kunjungan';
$pageBreadcrumb = 'Laporan & Riwayat Kunjungan';
$activeMenu     = 'riwayat';

$alertSuccess = '';
$alertError   = '';

// ==========================================
// 1. FILTER, SEARCH & PAGINATION
// ==========================================
$search      = trim($_GET['search'] ?? '');
$filterTgl   = trim($_GET['tanggal'] ?? '');
$filterStat  = trim($_GET['status'] ?? '');
$perPage     = 10;
$page        = max(1, (int)($_GET['page'] ?? 1));

$conditions = [];
$params     = [];

if ($search !== '') {
    $conditions[]  = "(k.no_antrean LIKE :kw OR p.no_rm LIKE :kw OR p.nama_pasien LIKE :kw OR d.nama_dokter LIKE :kw OR pl.nama_poli LIKE :kw)";
    $params[':kw'] = '%' . $search . '%';
}

if ($filterTgl !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $filterTgl);
    if ($dt && $dt->format('Y-m-d') === $filterTgl) {
        $conditions[]   = "k.tanggal_kunjungan = :tgl";
        $params[':tgl'] = $filterTgl;
    } else {
        $filterTgl = '';
    }
}

$allowedStatus = ['Menunggu', 'Diperiksa', 'Selesai'];
if ($filterStat !== '' && in_array($filterStat, $allowedStatus, true)) {
    $conditions[]      = "k.status = :status";
    $params[':status'] = $filterStat;
} else {
    $filterStat = '';
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Hitung total data sesuai filter
$stmtCount = $pdo->prepare("
    SELECT COUNT(*)
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id_pasien
    JOIN dokter d ON k.id_dokter = d.id_dokter
    JOIN poli pl ON d.id_poli = pl.id_poli
    $whereSql
");
$stmtCount->execute($params);
$totalData  = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Ambil data riwayat kunjungan
$stmtList = $pdo->prepare("
    SELECT k.id_kunjungan, k.no_antrean, k.tanggal_kunjungan, k.status,
           p.no_rm, p.nama_pasien,
           d.nama_dokter,
           pl.nama_poli
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id_pasien
    JOIN dokter d ON k.id_dokter = d.id_dokter
    JOIN poli pl ON d.id_poli = pl.id_poli
    $whereSql
    ORDER BY k.tanggal_kunjungan DESC, k.no_antrean DESC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $val) {
    $stmtList->bindValue($key, $val, PDO::PARAM_STR);
}
$stmtList->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtList->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtList->execute();
$riwayatList = $stmtList->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<?php if ($alertSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm small" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($alertSuccess, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($alertError): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($alertError, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card-soft p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h5 class="fw-bold mb-1">Riwayat Kunjungan Pasien</h5>
            <p class="text-muted small mb-0">
                Total: <?= $totalData ?> kunjungan tercatat<?= ($search !== '' || $filterTgl !== '' || $filterStat !== '') ? ' (hasil filter)' : '' ?>
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <!-- Form Search & Filter -->
            <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
                <input type="text" name="search" class="form-control form-control-sm"
                       style="min-width: 200px;"
                       placeholder="Cari antrean, RM, pasien, dokter..."
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">

                <input type="date" name="tanggal" class="form-control form-control-sm"
                       style="width: auto;"
                       value="<?= htmlspecialchars($filterTgl, ENT_QUOTES, 'UTF-8') ?>">

                <select name="status" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Semua Status</option>
                    <option value="Menunggu" <?= $filterStat === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="Diperiksa" <?= $filterStat === 'Diperiksa' ? 'selected' : '' ?>>Diperiksa</option>
                    <option value="Selesai" <?= $filterStat === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>

                <button type="submit" class="btn btn-sm btn-outline-primary" title="Filter / Cari">
                    <i class="bi bi-search"></i>
                </button>

                <?php if ($search !== '' || $filterTgl !== '' || $filterStat !== ''): ?>
                    <a href="riwayat.php" class="btn btn-sm btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>Tgl. Kunjungan</th>
                    <th>No. Antrean</th>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th>Poli</th>
                    <th>Dokter</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($riwayatList)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <?= ($search !== '' || $filterTgl !== '' || $filterStat !== '') ? 'Data riwayat kunjungan tidak ditemukan.' : 'Belum ada riwayat kunjungan pasien.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatList as $i => $row):
                        $tglRaw  = $row['tanggal_kunjungan'] ?? '';
                        $tglTs   = $tglRaw !== '' ? strtotime($tglRaw) : false;
                        $tglShow = $tglTs !== false ? date('d/m/Y', $tglTs) : '-';

                        $status     = $row['status'];
                        $badgeClass = 'badge-menunggu';
                        if (strtolower($status) === 'diperiksa') $badgeClass = 'badge-diperiksa';
                        elseif (strtolower($status) === 'selesai') $badgeClass = 'badge-selesai';
                    ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($tglShow, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($row['no_antrean'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-muted"><?= htmlspecialchars($row['no_rm'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="fw-medium"><?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis">
                                    <?= htmlspecialchars($row['nama_poli'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['nama_dokter'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge rounded-pill px-3 py-1 fw-medium <?= $badgeClass ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Navigasi Pagination -->
    <?php if ($totalPages > 1): ?>
        <?php
        $queryParts = [];
        if ($search !== '')     $queryParts[] = 'search=' . urlencode($search);
        if ($filterTgl !== '')  $queryParts[] = 'tanggal=' . urlencode($filterTgl);
        if ($filterStat !== '') $queryParts[] = 'status=' . urlencode($filterStat);
        $extraQuery = !empty($queryParts) ? '&' . implode('&', $queryParts) : '';
        ?>
        <nav aria-label="Navigasi halaman riwayat" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
            <span class="small text-muted">
                Halaman <?= $page ?> dari <?= $totalPages ?>
            </span>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?><?= $extraQuery ?>">Sebelumnya</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?><?= $extraQuery ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?><?= $extraQuery ?>">Berikutnya</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>