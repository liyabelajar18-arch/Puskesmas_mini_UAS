<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Data Dokter';
$pageBreadcrumb = 'Manajemen Dokter';
$activeMenu     = 'dokter';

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
        $id_poli      = (int)($_POST['id_poli'] ?? 0);
        $nip          = trim($_POST['nip'] ?? '');
        $nama_dokter  = trim($_POST['nama_dokter'] ?? '');
        $spesialisasi = trim($_POST['spesialisasi'] ?? '');

        // TODO (Ival): Lengkapi validasi server-side (format NIP, panjang karakter, dll.)
        if ($id_poli <= 0 || $nip === '' || $nama_dokter === '') {
            $alertError = 'Poli, NIP, dan Nama Dokter wajib diisi.';
        } else {
            $spesialisasiDb = $spesialisasi !== '' ? $spesialisasi : null;
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO dokter (id_poli, nip, nama_dokter, spesialisasi)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$id_poli, $nip, $nama_dokter, $spesialisasiDb]);
                $alertSuccess = 'Data dokter baru berhasil ditambahkan!';
            } catch (PDOException $e) {
                $errCode = $e->errorInfo[1] ?? null;
                if ($errCode === 1062) {
                    $alertError = 'NIP sudah terdaftar, gunakan NIP lain.';
                } elseif ($errCode === 1452) {
                    $alertError = 'Poli yang dipilih tidak ditemukan.';
                } else {
                    $alertError = 'Gagal menambah data dokter.';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id_dokter    = (int)($_POST['id_dokter'] ?? 0);
        $id_poli      = (int)($_POST['id_poli'] ?? 0);
        $nip          = trim($_POST['nip'] ?? '');
        $nama_dokter  = trim($_POST['nama_dokter'] ?? '');
        $spesialisasi = trim($_POST['spesialisasi'] ?? '');

        // TODO (Ival): Lengkapi validasi server-side untuk form edit
        if ($id_dokter <= 0 || $id_poli <= 0 || $nip === '' || $nama_dokter === '') {
            $alertError = 'Data tidak lengkap untuk diperbarui.';
        } else {
            $spesialisasiDb = $spesialisasi !== '' ? $spesialisasi : null;
            try {
                $stmt = $pdo->prepare("
                    UPDATE dokter
                    SET id_poli = ?, nip = ?, nama_dokter = ?, spesialisasi = ?
                    WHERE id_dokter = ?
                ");
                $stmt->execute([$id_poli, $nip, $nama_dokter, $spesialisasiDb, $id_dokter]);
                $alertSuccess = 'Data dokter berhasil diperbarui!';
            } catch (PDOException $e) {
                $errCode = $e->errorInfo[1] ?? null;
                if ($errCode === 1062) {
                    $alertError = 'NIP sudah digunakan dokter lain.';
                } elseif ($errCode === 1452) {
                    $alertError = 'Poli yang dipilih tidak ditemukan.';
                } else {
                    $alertError = 'Gagal memperbarui data dokter.';
                }
            }
        }
    } elseif ($action === 'hapus') {
        $id_dokter = (int)($_POST['id_dokter'] ?? 0);
        if ($id_dokter > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM dokter WHERE id_dokter = ?");
                $stmt->execute([$id_dokter]);
                $alertSuccess = 'Data dokter berhasil dihapus!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1451)
                    ? 'Data dokter tidak dapat dihapus karena masih tercatat di data kunjungan.'
                    : 'Gagal menghapus data dokter.';
            }
        }
    }
}

// ==========================================
// 2. READ DATA POLI (DROPDOWN) & DATA DOKTER
// ==========================================
$poliList = $pdo->query("SELECT id_poli, nama_poli FROM poli ORDER BY nama_poli ASC")->fetchAll(PDO::FETCH_ASSOC);

// TODO (Ival): Tambahkan logika Search (WHERE ... LIKE ?) dan Pagination (LIMIT ... OFFSET ...) di sini
$stmtList = $pdo->query("
    SELECT d.id_dokter, d.id_poli, d.nip, d.nama_dokter, d.spesialisasi, pl.nama_poli
    FROM dokter d
    LEFT JOIN poli pl ON d.id_poli = pl.id_poli
    ORDER BY d.id_dokter DESC
");
$dokterList = $stmtList->fetchAll(PDO::FETCH_ASSOC);
$totalData  = count($dokterList);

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
<?php if (empty($poliList)): ?>
    <div class="alert alert-warning border-0 shadow-sm small" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>Data Poli masih kosong. Tambahkan data di menu
        <a href="poli.php" class="alert-link">Data Poli</a> terlebih dahulu sebelum menambah dokter.
    </div>
<?php endif; ?>

<div class="card-soft p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h5 class="fw-bold mb-1">Daftar Dokter</h5>
            <p class="text-muted small mb-0">Total: <?= $totalData ?> dokter aktif</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <!-- TODO (Ival): Letakkan form Search di sebelah tombol Tambah Dokter ini -->
            <button type="button" class="btn btn-sm text-white fw-semibold px-3"
                    style="background: linear-gradient(90deg, #57C9FC, #38B2F6);"
                    data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-lg me-1"></i> Tambah Dokter
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>NIP</th>
                    <th>Nama Dokter</th>
                    <th>Poli</th>
                    <th>Spesialisasi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($dokterList)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada data dokter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($dokterList as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($row['nip'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="fw-medium"><?= htmlspecialchars($row['nama_dokter'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis">
                                    <?= htmlspecialchars($row['nama_poli'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-muted"><?= htmlspecialchars($row['spesialisasi'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-edit"
                                        data-bs-toggle="modal" data-bs-target="#modalEdit"
                                        data-id="<?= (int)$row['id_dokter'] ?>"
                                        data-poli="<?= (int)$row['id_poli'] ?>"
                                        data-nip="<?= htmlspecialchars($row['nip'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-nama="<?= htmlspecialchars($row['nama_dokter'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-spesialisasi="<?= htmlspecialchars($row['spesialisasi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data dokter ini?');">
                                    <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id_dokter" value="<?= (int)$row['id_dokter'] ?>">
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

<!-- MODAL TAMBAH DOKTER -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Dokter Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <!-- TODO (Ival): Tambahkan atribut/JS validasi client-side sesuai standar -->
                <div class="mb-3">
                    <label class="form-label fw-medium">NIP <span class="text-danger">*</span></label>
                    <input type="text" name="nip" class="form-control form-control-sm" maxlength="30" placeholder="Contoh: 198501012010011001" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Dokter <span class="text-danger">*</span></label>
                    <input type="text" name="nama_dokter" class="form-control form-control-sm" maxlength="120" placeholder="Contoh: dr. Budi Santoso" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Poli Tugas <span class="text-danger">*</span></label>
                    <select name="id_poli" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Poli --</option>
                        <?php foreach ($poliList as $poli): ?>
                            <option value="<?= (int)$poli['id_poli'] ?>"><?= htmlspecialchars($poli['nama_poli'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Spesialisasi</label>
                    <input type="text" name="spesialisasi" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Dokter Umum">
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;" <?= empty($poliList) ? 'disabled' : '' ?>>Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT DOKTER -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id_dokter" id="edit-id">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Edit Data Dokter</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">NIP <span class="text-danger">*</span></label>
                    <input type="text" name="nip" id="edit-nip" class="form-control form-control-sm" maxlength="30" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Dokter <span class="text-danger">*</span></label>
                    <input type="text" name="nama_dokter" id="edit-nama" class="form-control form-control-sm" maxlength="120" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Poli Tugas <span class="text-danger">*</span></label>
                    <select name="id_poli" id="edit-poli" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Poli --</option>
                        <?php foreach ($poliList as $poli): ?>
                            <option value="<?= (int)$poli['id_poli'] ?>"><?= htmlspecialchars($poli['nama_poli'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Spesialisasi</label>
                    <input type="text" name="spesialisasi" id="edit-spesialisasi" class="form-control form-control-sm" maxlength="100">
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
        document.getElementById('edit-id').value           = btn.dataset.id;
        document.getElementById('edit-poli').value         = btn.dataset.poli;
        document.getElementById('edit-nip').value          = btn.dataset.nip;
        document.getElementById('edit-nama').value         = btn.dataset.nama;
        document.getElementById('edit-spesialisasi').value = btn.dataset.spesialisasi;
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>