<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Data Poli';
$pageBreadcrumb = 'Manajemen Poli';
$activeMenu     = 'poli';

$alertSuccess = '';
$alertError   = '';

// ==========================================
// 1. PROSES CRUD (TAMBAH, EDIT, HAPUS)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // TODO (Daus): Aktifkan verifikasi CSRF di sini
    // verify_csrf_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama_poli = trim($_POST['nama_poli'] ?? '');
        $lokasi    = trim($_POST['lokasi'] ?? '');

        // TODO (Ival): Lengkapi validasi server-side (panjang karakter, karakter diizinkan, dll.)
        if ($nama_poli === '') {
            $alertError = 'Nama Poli wajib diisi.';
        } else {
            $lokasiDb = $lokasi !== '' ? $lokasi : null;
            try {
                $stmt = $pdo->prepare("INSERT INTO poli (nama_poli, lokasi) VALUES (?, ?)");
                $stmt->execute([$nama_poli, $lokasiDb]);
                $alertSuccess = 'Data poli baru berhasil ditambahkan!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1062)
                    ? 'Nama poli sudah terdaftar, gunakan nama lain.'
                    : 'Gagal menambah data poli.';
            }
        }
    } elseif ($action === 'edit') {
        $id_poli   = (int)($_POST['id_poli'] ?? 0);
        $nama_poli = trim($_POST['nama_poli'] ?? '');
        $lokasi    = trim($_POST['lokasi'] ?? '');

        // TODO (Ival): Lengkapi validasi server-side untuk form edit
        if ($id_poli <= 0 || $nama_poli === '') {
            $alertError = 'Data tidak lengkap untuk diperbarui.';
        } else {
            $lokasiDb = $lokasi !== '' ? $lokasi : null;
            try {
                $stmt = $pdo->prepare("UPDATE poli SET nama_poli = ?, lokasi = ? WHERE id_poli = ?");
                $stmt->execute([$nama_poli, $lokasiDb, $id_poli]);
                $alertSuccess = 'Data poli berhasil diperbarui!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1062)
                    ? 'Nama poli sudah digunakan data lain.'
                    : 'Gagal memperbarui data poli.';
            }
        }
    } elseif ($action === 'hapus') {
        $id_poli = (int)($_POST['id_poli'] ?? 0);
        if ($id_poli > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM poli WHERE id_poli = ?");
                $stmt->execute([$id_poli]);
                $alertSuccess = 'Data poli berhasil dihapus!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1451)
                    ? 'Data poli tidak dapat dihapus karena masih digunakan oleh data dokter.'
                    : 'Gagal menghapus data poli.';
            }
        }
    }
}

// ==========================================
// 2. READ DATA POLI
// ==========================================
// TODO (Ival): Tambahkan logika Search (WHERE ... LIKE ?) dan Pagination (LIMIT ... OFFSET ...) di sini
$stmtList  = $pdo->query("SELECT id_poli, nama_poli, lokasi FROM poli ORDER BY id_poli DESC");
$poliList  = $stmtList->fetchAll(PDO::FETCH_ASSOC);
$totalData = count($poliList);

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
            <h5 class="fw-bold mb-1">Daftar Poli</h5>
            <p class="text-muted small mb-0">Total: <?= $totalData ?> layanan poli tersedia</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <!-- TODO (Ival): Letakkan form Search di sebelah tombol Tambah Poli ini -->
            <button type="button" class="btn btn-sm text-white fw-semibold px-3"
                    style="background: linear-gradient(90deg, #57C9FC, #38B2F6);"
                    data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-lg me-1"></i> Tambah Poli
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>Nama Poli</th>
                    <th>Lokasi / Ruangan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($poliList)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">Belum ada data poli.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($poliList as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($row['nama_poli'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-muted"><?= htmlspecialchars($row['lokasi'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-edit"
                                        data-bs-toggle="modal" data-bs-target="#modalEdit"
                                        data-id="<?= (int)$row['id_poli'] ?>"
                                        data-nama="<?= htmlspecialchars($row['nama_poli'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data poli ini?');">
                                    <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id_poli" value="<?= (int)$row['id_poli'] ?>">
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

    <!-- TODO (Ival): Letakkan navigasi Pagination di sini -->
</div>

<!-- MODAL TAMBAH POLI -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Poli Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <!-- TODO (Ival): Tambahkan atribut/JS validasi client-side sesuai standar -->
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Poli <span class="text-danger">*</span></label>
                    <input type="text" name="nama_poli" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Poli Umum" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Lokasi / Ruangan</label>
                    <input type="text" name="lokasi" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Lantai 1, Ruang A">
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT POLI -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id_poli" id="edit-id">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Edit Data Poli</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Poli <span class="text-danger">*</span></label>
                    <input type="text" name="nama_poli" id="edit-nama" class="form-control form-control-sm" maxlength="100" required>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Lokasi / Ruangan</label>
                    <input type="text" name="lokasi" id="edit-lokasi" class="form-control form-control-sm" maxlength="100">
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('edit-id').value     = btn.dataset.id;
        document.getElementById('edit-nama').value   = btn.dataset.nama;
        document.getElementById('edit-lokasi').value = btn.dataset.lokasi;
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>