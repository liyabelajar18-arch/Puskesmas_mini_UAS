<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
cekRole(['dokter']);
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Resep Obat';
$pageBreadcrumb = 'Transaksi Resep Obat';
$activeMenu     = 'resep';

$alertSuccess = '';
$alertError   = '';

// ==========================================
// 1. PROSES CRUD RESEP (TAMBAH & HAPUS)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // TODO (Daus): Aktifkan verifikasi CSRF di sini
    // verify_csrf_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $id_kunjungan = (int)($_POST['id_kunjungan'] ?? 0);
        $nama_obat    = trim($_POST['nama_obat'] ?? '');
        $dosis        = trim($_POST['dosis'] ?? '');
        $jumlah       = (int)($_POST['jumlah'] ?? 0);
        $catatan      = trim($_POST['catatan'] ?? '');

        if ($id_kunjungan <= 0 || $nama_obat === '' || $dosis === '' || $jumlah <= 0) {
            $alertError = 'Kunjungan, Nama Obat, Dosis, dan Jumlah wajib diisi dengan benar.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO resep_obat (id_kunjungan, nama_obat, dosis, jumlah, catatan)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $id_kunjungan,
                    $nama_obat,
                    $dosis,
                    $jumlah,
                    $catatan !== '' ? $catatan : null
                ]);
                $alertSuccess = 'Resep obat berhasil ditambahkan!';
            } catch (PDOException $e) {
                $alertError = 'Gagal menambah resep: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'hapus') {
        $id_resep = (int)($_POST['id_resep'] ?? 0);
        if ($id_resep > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM resep_obat WHERE id_resep = ?");
                $stmt->execute([$id_resep]);
                $alertSuccess = 'Resep obat berhasil dihapus!';
            } catch (PDOException $e) {
                $alertError = 'Gagal menghapus resep obat.';
            }
        }
    }
}

// ==========================================
// 2. READ DATA KUNJUNGAN & DAFTAR RESEP
// ==========================================
$kunjunganList = $pdo->query("
    SELECT k.id_kunjungan, k.no_antrean, k.tanggal_kunjungan, p.nama_pasien, p.no_rm
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id_pasien
    ORDER BY k.tanggal_kunjungan DESC, k.id_kunjungan DESC
")->fetchAll(PDO::FETCH_ASSOC);

$search  = trim($_GET['search'] ?? '');
$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));

$whereSql = '';
$params   = [];
if ($search !== '') {
    $whereSql      = "WHERE r.nama_obat LIKE :kw OR p.nama_pasien LIKE :kw OR k.no_antrean LIKE :kw";
    $params[':kw'] = '%' . $search . '%';
}

$stmtCount = $pdo->prepare("
    SELECT COUNT(*)
    FROM resep_obat r
    JOIN kunjungan k ON r.id_kunjungan = k.id_kunjungan
    JOIN pasien p ON k.id_pasien = p.id_pasien
    $whereSql
");
$stmtCount->execute($params);
$totalData  = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$stmtList = $pdo->prepare("
    SELECT r.id_resep, r.nama_obat, r.dosis, r.jumlah, r.catatan,
           k.no_antrean, k.tanggal_kunjungan,
           p.nama_pasien, p.no_rm
    FROM resep_obat r
    JOIN kunjungan k ON r.id_kunjungan = k.id_kunjungan
    JOIN pasien p ON k.id_pasien = p.id_pasien
    $whereSql
    ORDER BY r.id_resep DESC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $val) {
    $stmtList->bindValue($key, $val, PDO::PARAM_STR);
}
$stmtList->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtList->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtList->execute();
$resepList = $stmtList->fetchAll(PDO::FETCH_ASSOC);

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
            <h5 class="fw-bold mb-1">Daftar Resep Obat</h5>
            <p class="text-muted small mb-0">Total: <?= $totalData ?> resep tercatat</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <form method="GET" class="d-flex gap-1">
                <input type="text" name="search" class="form-control form-control-sm"
                       style="min-width: 210px;"
                       placeholder="Cari obat, pasien, antrean..."
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                <?php if ($search !== ''): ?>
                    <a href="resep.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </form>

            <button type="button" class="btn btn-sm text-white fw-semibold px-3"
                    style="background: linear-gradient(90deg, #57C9FC, #38B2F6);"
                    data-bs-toggle="modal" data-bs-target="#modalResep">
                <i class="bi bi-plus-lg me-1"></i> Tambah Resep
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>Antrean & Pasien</th>
                    <th>Nama Obat</th>
                    <th>Dosis</th>
                    <th>Jumlah</th>
                    <th>Catatan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($resepList)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data resep obat.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($resepList as $i => $row): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td>
                                <div class="fw-medium"><?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <?= htmlspecialchars($row['no_antrean'], ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($row['no_rm'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($row['nama_obat'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['dosis'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int)$row['jumlah'] ?></td>
                            <td class="text-muted"><?= htmlspecialchars($row['catatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end text-nowrap">
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus resep obat ini?');">
                                    <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id_resep" value="<?= (int)$row['id_resep'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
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

<!-- MODAL TAMBAH RESEP -->
<div class="modal fade" id="modalResep" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Resep Obat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">Kunjungan Pasien <span class="text-danger">*</span></label>
                    <select name="id_kunjungan" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Kunjungan --</option>
                        <?php foreach ($kunjunganList as $k): ?>
                            <option value="<?= (int)$k['id_kunjungan'] ?>">
                                <?= htmlspecialchars($k['no_antrean'] . ' - ' . $k['nama_pasien'] . ' (' . date('d/m/Y', strtotime($k['tanggal_kunjungan'])) . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Obat <span class="text-danger">*</span></label>
                    <input type="text" name="nama_obat" class="form-control form-control-sm" maxlength="120" placeholder="Contoh: Paracetamol 500mg" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label fw-medium">Dosis <span class="text-danger">*</span></label>
                        <input type="text" name="dosis" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: 3 x 1 hari" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label fw-medium">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" class="form-control form-control-sm" min="1" value="10" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Catatan</label>
                    <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255" placeholder="Contoh: Sesudah makan">
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Resep</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>