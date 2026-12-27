<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
cekRole(['admin', 'petugas']);
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Pendaftaran & Antrean';
$pageBreadcrumb = 'Transaksi Pendaftaran';
$activeMenu     = 'pendaftaran';

$alertSuccess = '';
$alertError   = '';

// ==========================================
// 1. PROSES CRUD (TAMBAH, UPDATE STATUS, HAPUS)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // TODO (Daus): Aktifkan verifikasi CSRF di sini
    // verify_csrf_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $id_pasien         = (int)($_POST['id_pasien'] ?? 0);
        $id_dokter         = (int)($_POST['id_dokter'] ?? 0);
        $tanggal_kunjungan = trim($_POST['tanggal_kunjungan'] ?? date('Y-m-d'));
        $keluhan           = trim($_POST['keluhan'] ?? '');

        $dt = DateTime::createFromFormat('Y-m-d', $tanggal_kunjungan);
        $tglValid = $dt && $dt->format('Y-m-d') === $tanggal_kunjungan;

        if ($id_pasien <= 0 || $id_dokter <= 0 || !$tglValid) {
            $alertError = 'Pasien, Dokter, dan Tanggal Kunjungan wajib diisi dengan benar.';
        } elseif ($keluhan !== '' && mb_strlen($keluhan) > 500) {
            $alertError = 'Keluhan maksimal 500 karakter.';
        } else {
            try {
                // Generate nomor antrean otomatis berdasarkan tanggal kunjungan
                $stmtNo = $pdo->prepare("SELECT COUNT(*) FROM kunjungan WHERE tanggal_kunjungan = ?");
                $stmtNo->execute([$tanggal_kunjungan]);
                $urut       = (int)$stmtNo->fetchColumn() + 1;
                $no_antrean = 'A-' . str_pad((string)$urut, 3, '0', STR_PAD_LEFT);

                $created_by = $_SESSION['user_id'] ?? null;

                $stmt = $pdo->prepare("
                    INSERT INTO kunjungan (id_pasien, id_dokter, no_antrean, tanggal_kunjungan, keluhan, status, created_by)
                    VALUES (?, ?, ?, ?, ?, 'Menunggu', ?)
                ");
                $stmt->execute([
                    $id_pasien,
                    $id_dokter,
                    $no_antrean,
                    $tanggal_kunjungan,
                    $keluhan !== '' ? $keluhan : null,
                    $created_by
                ]);
                $alertSuccess = "Pendaftaran berhasil! No. Antrean: $no_antrean";
            } catch (PDOException $e) {
                $alertError = 'Error DB: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'ubah_status') {
        $id_kunjungan = (int)($_POST['id_kunjungan'] ?? 0);
        $status       = trim($_POST['status'] ?? '');
        $allowed      = ['Menunggu', 'Diperiksa', 'Selesai'];

        if ($id_kunjungan > 0 && in_array($status, $allowed, true)) {
            try {
                $stmt = $pdo->prepare("UPDATE kunjungan SET status = ? WHERE id_kunjungan = ?");
                $stmt->execute([$status, $id_kunjungan]);
                $alertSuccess = 'Status antrean berhasil diperbarui!';
            } catch (PDOException $e) {
                $alertError = 'Error DB: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'hapus') {
        $id_kunjungan = (int)($_POST['id_kunjungan'] ?? 0);
        if ($id_kunjungan > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM kunjungan WHERE id_kunjungan = ?");
                $stmt->execute([$id_kunjungan]);
                $alertSuccess = 'Data pendaftaran berhasil dihapus!';
            } catch (PDOException $e) {
                $alertError = 'Data tidak dapat dihapus karena masih terkait dengan pemeriksaan/resep.';
            }
        }
    }
}

// ==========================================
// 2. READ DATA DROPDOWN & DAFTAR ANTREAN
// ==========================================
$pasienList = $pdo->query("SELECT id_pasien, no_rm, nama_pasien FROM pasien ORDER BY nama_pasien ASC")->fetchAll(PDO::FETCH_ASSOC);
$dokterList = $pdo->query("
    SELECT d.id_dokter, d.nama_dokter, pl.nama_poli
    FROM dokter d
    LEFT JOIN poli pl ON d.id_poli = pl.id_poli
    ORDER BY d.nama_dokter ASC
")->fetchAll(PDO::FETCH_ASSOC);

$search     = trim($_GET['search'] ?? '');
$filterTgl  = trim($_GET['tanggal'] ?? date('Y-m-d'));
$perPage    = 10;
$page       = max(1, (int)($_GET['page'] ?? 1));

$conditions = [];
$params     = [];

if ($search !== '') {
    $conditions[]  = "(k.no_antrean LIKE :kw OR p.no_rm LIKE :kw OR p.nama_pasien LIKE :kw OR d.nama_dokter LIKE :kw OR pl.nama_poli LIKE :kw)";
    $params[':kw'] = '%' . $search . '%';
}
if ($filterTgl !== '') {
    $conditions[]   = "k.tanggal_kunjungan = :tgl";
    $params[':tgl'] = $filterTgl;
}
$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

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

$stmtList = $pdo->prepare("
    SELECT k.id_kunjungan, k.no_antrean, k.tanggal_kunjungan, k.keluhan, k.status,
           p.no_rm, p.nama_pasien,
           d.nama_dokter,
           pl.nama_poli
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id_pasien
    JOIN dokter d ON k.id_dokter = d.id_dokter
    JOIN poli pl ON d.id_poli = pl.id_poli
    $whereSql
    ORDER BY k.id_kunjungan DESC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $val) {
    $stmtList->bindValue($key, $val, PDO::PARAM_STR);
}
$stmtList->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtList->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtList->execute();
$antreanList = $stmtList->fetchAll(PDO::FETCH_ASSOC);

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
            <h5 class="fw-bold mb-1">Pendaftaran & Antrean Pasien</h5>
            <p class="text-muted small mb-0">Total: <?= $totalData ?> antrean</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <form method="GET" class="d-flex gap-1 flex-wrap">
                <input type="text" name="search" class="form-control form-control-sm"
                       style="min-width: 190px;"
                       placeholder="Cari antrean, RM, pasien..."
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <input type="date" name="tanggal" class="form-control form-control-sm"
                       style="width: auto;"
                       value="<?= htmlspecialchars($filterTgl, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary" title="Filter">
                    <i class="bi bi-search"></i>
                </button>
                <a href="pendaftaran.php" class="btn btn-sm btn-outline-secondary" title="Reset">
                    <i class="bi bi-x-lg"></i>
                </a>
            </form>

            <button type="button" class="btn btn-sm text-white fw-semibold px-3"
                    style="background: linear-gradient(90deg, #57C9FC, #38B2F6);"
                    data-bs-toggle="modal" data-bs-target="#modalDaftar">
                <i class="bi bi-plus-lg me-1"></i> Daftarkan Pasien
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>No. Antrean</th>
                    <th>Pasien</th>
                    <th>Poli & Dokter</th>
                    <th>Keluhan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($antreanList)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada antrean pada tanggal ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($antreanList as $i => $row):
                        $status = $row['status'];
                        $badgeClass = 'badge-menunggu';
                        if (strtolower($status) === 'diperiksa') {
                            $badgeClass = 'badge-diperiksa';
                        } elseif (strtolower($status) === 'selesai') {
                            $badgeClass = 'badge-selesai';
                        }
                    ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($row['no_antrean'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-medium"><?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($row['no_rm'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis mb-1">
                                    <?= htmlspecialchars($row['nama_poli'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <div class="text-muted" style="font-size: 0.78rem;"><?= htmlspecialchars($row['nama_dokter'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="text-muted" style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($row['keluhan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-1 fw-medium <?= $badgeClass ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" class="d-inline">
                                    <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
                                    <input type="hidden" name="action" value="ubah_status">
                                    <input type="hidden" name="id_kunjungan" value="<?= (int)$row['id_kunjungan'] ?>">
                                    <select name="status" class="form-select form-select-sm d-inline-block w-auto me-1" onchange="this.form.submit()">
                                        <option value="Menunggu" <?= $status === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                        <option value="Diperiksa" <?= $status === 'Diperiksa' ? 'selected' : '' ?>>Diperiksa</option>
                                        <option value="Selesai" <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                    </select>
                                </form>

                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus data pendaftaran ini?');">
                                    <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id_kunjungan" value="<?= (int)$row['id_kunjungan'] ?>">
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
        <?php
        $queryParts = [];
        if ($search !== '')    $queryParts[] = 'search=' . urlencode($search);
        if ($filterTgl !== '') $queryParts[] = 'tanggal=' . urlencode($filterTgl);
        $extraQuery = !empty($queryParts) ? '&' . implode('&', $queryParts) : '';
        ?>
        <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
            <span class="small text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></span>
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

<!-- MODAL DAFTAR PASIEN -->
<div class="modal fade" id="modalDaftar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Pendaftaran Pasien Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">Pasien <span class="text-danger">*</span></label>
                    <select name="id_pasien" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Pasien --</option>
                        <?php foreach ($pasienList as $p): ?>
                            <option value="<?= (int)$p['id_pasien'] ?>">
                                <?= htmlspecialchars($p['no_rm'] . ' - ' . $p['nama_pasien'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Dokter & Poli Tujuan <span class="text-danger">*</span></label>
                    <select name="id_dokter" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Dokter --</option>
                        <?php foreach ($dokterList as $d): ?>
                            <option value="<?= (int)$d['id_dokter'] ?>">
                                <?= htmlspecialchars($d['nama_dokter'] . ' (' . ($d['nama_poli'] ?? '-') . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Tanggal Kunjungan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kunjungan" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Keluhan Awal</label>
                    <textarea name="keluhan" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Contoh: Demam, pusing sejak kemarin..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Pendaftaran</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>