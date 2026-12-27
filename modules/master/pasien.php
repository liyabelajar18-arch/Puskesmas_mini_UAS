<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
// TODO (Daus): Aktifkan require CSRF setelah includes/csrf.php selesai
// require_once '../../includes/csrf.php';

$pageTitle      = 'Data Pasien';
$pageBreadcrumb = 'Manajemen Pasien';
$activeMenu     = 'pasien';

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
        $no_rm         = trim($_POST['no_rm'] ?? '');
        $nama_pasien   = trim($_POST['nama_pasien'] ?? '');
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
        $tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
        $no_hp         = trim($_POST['no_hp'] ?? '');
        $alamat        = trim($_POST['alamat'] ?? '');

        // TODO (Ival): Lengkapi validasi server-side (format No. RM, tanggal valid, No. HP, panjang karakter)
        if ($no_rm === '' || $nama_pasien === '' || !in_array($jenis_kelamin, ['L', 'P'], true)) {
            $alertError = 'No. RM, Nama Pasien, dan Jenis Kelamin wajib diisi.';
        } else {
            // Ubah string kosong menjadi null untuk kolom nullable (terutama tipe date)
            $tglDb    = $tanggal_lahir !== '' ? $tanggal_lahir : null;
            $hpDb     = $no_hp !== '' ? $no_hp : null;
            $alamatDb = $alamat !== '' ? $alamat : null;

            // TODO (Daus): Tambahkan proses upload foto_kartu di sini & sertakan kolom foto_kartu pada INSERT
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO pasien (no_rm, nama_pasien, jenis_kelamin, tanggal_lahir, alamat, no_hp)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$no_rm, $nama_pasien, $jenis_kelamin, $tglDb, $alamatDb, $hpDb]);
                $alertSuccess = 'Data pasien baru berhasil ditambahkan!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1062)
                    ? 'No. RM sudah terdaftar, gunakan No. RM lain.'
                    : 'Gagal menambah data pasien.';
            }
        }
    } elseif ($action === 'edit') {
        $id_pasien     = (int)($_POST['id_pasien'] ?? 0);
        $no_rm         = trim($_POST['no_rm'] ?? '');
        $nama_pasien   = trim($_POST['nama_pasien'] ?? '');
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
        $tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
        $no_hp         = trim($_POST['no_hp'] ?? '');
        $alamat        = trim($_POST['alamat'] ?? '');

        // TODO (Ival): Lengkapi validasi server-side untuk form edit
        if ($id_pasien <= 0 || $no_rm === '' || $nama_pasien === '' || !in_array($jenis_kelamin, ['L', 'P'], true)) {
            $alertError = 'Data tidak lengkap untuk diperbarui.';
        } else {
            $tglDb    = $tanggal_lahir !== '' ? $tanggal_lahir : null;
            $hpDb     = $no_hp !== '' ? $no_hp : null;
            $alamatDb = $alamat !== '' ? $alamat : null;

            // TODO (Daus): Tambahkan logika ganti foto_kartu (hapus file lama jika diunggah ulang)
            try {
                $stmt = $pdo->prepare("
                    UPDATE pasien
                    SET no_rm = ?, nama_pasien = ?, jenis_kelamin = ?, tanggal_lahir = ?, alamat = ?, no_hp = ?
                    WHERE id_pasien = ?
                ");
                $stmt->execute([$no_rm, $nama_pasien, $jenis_kelamin, $tglDb, $alamatDb, $hpDb, $id_pasien]);
                $alertSuccess = 'Data pasien berhasil diperbarui!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1062)
                    ? 'No. RM sudah digunakan pasien lain.'
                    : 'Gagal memperbarui data pasien.';
            }
        }
    } elseif ($action === 'hapus') {
        $id_pasien = (int)($_POST['id_pasien'] ?? 0);
        if ($id_pasien > 0) {
            try {
                // TODO (Daus): Hapus file foto_kartu dari folder uploads/ sebelum/sesudah DELETE
                $stmt = $pdo->prepare("DELETE FROM pasien WHERE id_pasien = ?");
                $stmt->execute([$id_pasien]);
                $alertSuccess = 'Data pasien berhasil dihapus!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1451)
                    ? 'Data pasien tidak dapat dihapus karena masih memiliki riwayat kunjungan.'
                    : 'Gagal menghapus data pasien.';
            }
        }
    }
}

// ==========================================
// 2. READ DATA PASIEN
// ==========================================
// TODO (Ival): Tambahkan logika Search (WHERE ... LIKE ?) dan Pagination (LIMIT ... OFFSET ...) di sini
$stmtList = $pdo->query("
    SELECT id_pasien, no_rm, nama_pasien, jenis_kelamin, tanggal_lahir, alamat, no_hp, foto_kartu, created_at
    FROM pasien
    ORDER BY id_pasien DESC
");
$pasienList = $stmtList->fetchAll(PDO::FETCH_ASSOC);
$totalData  = count($pasienList);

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
            <h5 class="fw-bold mb-1">Daftar Pasien</h5>
            <p class="text-muted small mb-0">Total: <?= $totalData ?> pasien terdaftar</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <!-- TODO (Ival): Letakkan form Search di sebelah tombol Tambah Pasien ini -->
            <button type="button" class="btn btn-sm text-white fw-semibold px-3"
                    style="background: linear-gradient(90deg, #57C9FC, #38B2F6);"
                    data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-lg me-1"></i> Tambah Pasien
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th>L/P</th>
                    <th>Tgl. Lahir</th>
                    <th>No. HP</th>
                    <th>Alamat</th>
                    <!-- TODO (Daus): Tambahkan kolom Foto Kartu Pasien di sini -->
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($pasienList)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data pasien.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pasienList as $i => $row): ?>
                        <?php
                        $tglRaw  = $row['tanggal_lahir'] ?? '';
                        $tglTs   = $tglRaw !== '' ? strtotime($tglRaw) : false;
                        $tglShow = $tglTs !== false ? date('d/m/Y', $tglTs) : '-';
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td class="fw-semibold text-primary"><?= htmlspecialchars($row['no_rm'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="fw-medium"><?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge rounded-pill <?= $row['jenis_kelamin'] === 'L' ? 'bg-info-subtle text-info-emphasis' : 'bg-danger-subtle text-danger-emphasis' ?>">
                                    <?= htmlspecialchars($row['jenis_kelamin'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-nowrap"><?= htmlspecialchars($tglShow, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-muted" style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($row['alamat'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-edit"
                                        data-bs-toggle="modal" data-bs-target="#modalEdit"
                                        data-id="<?= (int)$row['id_pasien'] ?>"
                                        data-rm="<?= htmlspecialchars($row['no_rm'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-nama="<?= htmlspecialchars($row['nama_pasien'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-jk="<?= htmlspecialchars($row['jenis_kelamin'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-tgl="<?= htmlspecialchars($tglRaw, ENT_QUOTES, 'UTF-8') ?>"
                                        data-hp="<?= htmlspecialchars($row['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        data-alamat="<?= htmlspecialchars($row['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data pasien ini?');">
                                    <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id_pasien" value="<?= (int)$row['id_pasien'] ?>">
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

<!-- MODAL TAMBAH PASIEN -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <!-- TODO (Daus): Tambahkan enctype="multipart/form-data" saat fitur upload foto_kartu dipasang -->
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Pasien Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <!-- TODO (Ival): Tambahkan atribut/JS validasi client-side sesuai standar -->
                <div class="mb-3">
                    <label class="form-label fw-medium">No. Rekam Medis <span class="text-danger">*</span></label>
                    <input type="text" name="no_rm" class="form-control form-control-sm" maxlength="30" placeholder="Contoh: RM-001" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_pasien" class="form-control form-control-sm" maxlength="120" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="jenis_kelamin" class="form-select form-select-sm" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">No. HP</label>
                    <input type="text" name="no_hp" class="form-control form-control-sm" maxlength="25" placeholder="08xxxxxxxx">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Alamat</label>
                    <textarea name="alamat" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <!-- TODO (Daus): Tambahkan input type="file" name="foto_kartu" di sini -->
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT PASIEN -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <!-- TODO (Daus): Tambahkan enctype="multipart/form-data" saat fitur upload foto_kartu dipasang -->
        <form method="POST" class="modal-content border-0 shadow">
            <!-- TODO (Daus): Sisipkan tag PHP csrf_field() di sini -->
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id_pasien" id="edit-id">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Edit Data Pasien</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">No. Rekam Medis <span class="text-danger">*</span></label>
                    <input type="text" name="no_rm" id="edit-rm" class="form-control form-control-sm" maxlength="30" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_pasien" id="edit-nama" class="form-control form-control-sm" maxlength="120" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="jenis_kelamin" id="edit-jk" class="form-select form-select-sm" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="edit-tgl" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">No. HP</label>
                    <input type="text" name="no_hp" id="edit-hp" class="form-control form-control-sm" maxlength="25">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-medium">Alamat</label>
                    <textarea name="alamat" id="edit-alamat" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <!-- TODO (Daus): Tambahkan input file ganti foto_kartu + hidden foto_lama di sini -->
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
        document.getElementById('edit-rm').value     = btn.dataset.rm;
        document.getElementById('edit-nama').value   = btn.dataset.nama;
        document.getElementById('edit-jk').value     = btn.dataset.jk;
        document.getElementById('edit-tgl').value    = btn.dataset.tgl;
        document.getElementById('edit-hp').value     = btn.dataset.hp;
        document.getElementById('edit-alamat').value = btn.dataset.alamat;
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>