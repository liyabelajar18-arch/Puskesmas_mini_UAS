<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
cekRole(['dokter']);
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Pemeriksaan Pasien';
$pageBreadcrumb = 'Transaksi Pemeriksaan';
$activeMenu     = 'pemeriksaan';

$alertSuccess = '';
$alertError   = '';

// ==========================================
// 1. PROSES SIMPAN PEMERIKSAAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // TODO (Daus): Aktifkan verifikasi CSRF di sini
    // verify_csrf_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'periksa') {
        $id_kunjungan = (int)($_POST['id_kunjungan'] ?? 0);
        $diagnosa     = trim($_POST['diagnosa'] ?? '');
        $status       = trim($_POST['status'] ?? 'Selesai');

        if ($id_kunjungan <= 0 || $diagnosa === '') {
            $alertError = 'Diagnosa wajib diisi.';
        } elseif (!in_array($status, ['Diperiksa', 'Selesai'], true)) {
            $alertError = 'Status tidak valid.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE kunjungan
                    SET diagnosa = ?, status = ?
                    WHERE id_kunjungan = ?
                ");
                $stmt->execute([
                    $diagnosa,
                    $status,
                    $id_kunjungan
                ]);
                $alertSuccess = 'Hasil pemeriksaan berhasil disimpan!';
            } catch (PDOException $e) {
                $alertError = 'Gagal menyimpan pemeriksaan.';
            }
        }
    }
}

// ==========================================
// 2. READ ANTREAN PEMERIKSAAN
// ==========================================
$search  = trim($_GET['search'] ?? '');
$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));

$whereSql = '';
$params   = [];
if ($search !== '') {
    $whereSql      = "WHERE (k.no_antrean LIKE :kw OR p.no_rm LIKE :kw OR p.nama_pasien LIKE :kw OR pl.nama_poli LIKE :kw)";
    $params[':kw'] = '%' . $search . '%';
}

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
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$stmtList = $pdo->prepare("
    SELECT k.id_kunjungan, k.no_antrean, k.tanggal_kunjungan, k.keluhan, k.diagnosa, k.status,
           p.no_rm, p.nama_pasien,
           d.nama_dokter,
           pl.nama_poli
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id_pasien
    JOIN dokter d ON k.id_dokter = d.id_dokter
    JOIN poli pl ON d.id_poli = pl.id_poli
    $whereSql
    ORDER BY FIELD(k.status, 'Diperiksa', 'Menunggu', 'Selesai'), k.tanggal_kunjungan DESC, k.no_antrean ASC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $val) {
    $stmtList->bindValue($key, $val, PDO::PARAM_STR);
}
$stmtList->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtList->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtList->execute();
$listPemeriksaan = $stmtList->fetchAll(PDO::FETCH_ASSOC);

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
            <h5 class="fw-bold mb-1">Pemeriksaan Pasien</h5>
            <p class="text-muted small mb-0">Total: <?= $totalData ?> kunjungan</p>
        </div>

        <form method="GET" class="d-flex gap-1">
            <input type="text" name="search" class="form-control form-control-sm"
                   style="min-width: 220px;"
                   placeholder="Cari antrean, RM, pasien, poli..."
                   value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
            <?php if ($search !== ''): ?>
                <a href="pemeriksaan.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>Antrean</th>
                    <th>Pasien</th>
                    <th>Keluhan</th>
                    <th>Diagnosa</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($listPemeriksaan)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada pasien untuk diperiksa.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($listPemeriksaan as $i => $row):
                        $status = $row['status'];
                        $badgeClass = 'badge-menunggu';
                        if (strtolower($status) === 'diperiksa') $badgeClass = 'badge-diperiksa';
                        elseif (strtolower($status) === 'selesai') $badgeClass = 'badge-selesai';
                    ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($row['no_antrean'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-medium"><?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <?= htmlspecialchars($row['no_rm'], ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($row['nama_poli'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>
                            <td class="text-muted" style="max-width: 160px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($row['keluhan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-muted" style="max-width: 160px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($row['diagnosa'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-1 fw-medium <?= $badgeClass ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-periksa"
                                        data-bs-toggle="modal" data-bs-target="#modalPeriksa"
                                        data-id="<?= (int)$row['id_kunjungan'] ?>"
                                        data-pasien="<?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-keluhan="<?= htmlspecialchars($row['keluhan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        data-diagnosa="<?= htmlspecialchars($row['diagnosa'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi bi-heart-pulse me-1"></i> Periksa
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <?php $searchQuery = $search !== '' ? '&search=' . urlencode($search) : ''; ?>
        <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
            <span class="small text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></span>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?><?= $searchQuery ?>">Sebelumnya</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?><?= $searchQuery ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?><?= $searchQuery ?>">Berikutnya</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<!-- MODAL PERIKSA -->
<div class="modal fade" id="modalPeriksa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="periksa">
            <input type="hidden" name="id_kunjungan" id="periksa-id">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Form Pemeriksaan: <span id="periksa-pasien" class="text-primary"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">Keluhan Awal</label>
                    <textarea id="periksa-keluhan" class="form-control form-control-sm bg-light" rows="2" readonly></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Diagnosa <span class="text-danger">*</span></label>
                    <textarea name="diagnosa" id="periksa-diagnosa" class="form-control form-control-sm" rows="3" required placeholder="Masukkan diagnosa dokter..."></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Status Kunjungan</label>
                    <select name="status" id="periksa-status" class="form-select form-select-sm" required>
                        <option value="Diperiksa">Masih Diperiksa</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Hasil</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.btn-periksa').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('periksa-id').value         = btn.dataset.id;
        document.getElementById('periksa-pasien').innerText = btn.dataset.pasien;
        document.getElementById('periksa-keluhan').value    = btn.dataset.keluhan || '-';
        document.getElementById('periksa-diagnosa').value   = btn.dataset.diagnosa;
        document.getElementById('periksa-status').value     = btn.dataset.status === 'Menunggu' ? 'Selesai' : btn.dataset.status;
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>