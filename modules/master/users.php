<?php
require_once '../../config/koneksi.php';
require_once '../../includes/auth_Check.php';
cekRole(['admin']);
require_once '../../includes/csrf.php';

$pageTitle      = 'Kelola Pengguna';
$pageBreadcrumb = 'Manajemen Pengguna';
$activeMenu     = 'users';

$alertSuccess = '';
$alertError   = '';

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$allowedRoles  = ['admin', 'dokter', 'petugas'];

// ==========================================
// 1. PROSES CRUD (TAMBAH, EDIT, HAPUS)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'tambah') {
        $nama_lengkap    = is_string($_POST['nama_lengkap'] ?? null) ? trim($_POST['nama_lengkap']) : '';
        $username        = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
        $role            = is_string($_POST['role'] ?? null) ? strtolower(trim($_POST['role'])) : '';
        $password        = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

        if ($nama_lengkap === '' || $username === '' || $password === '' || !in_array($role, $allowedRoles, true)) {
            $alertError = 'Nama lengkap, username, password, dan role wajib diisi dengan benar.';
        } elseif (mb_strlen($nama_lengkap) < 3 || mb_strlen($nama_lengkap) > 100) {
            $alertError = 'Nama lengkap harus terdiri dari 3–100 karakter.';
        } elseif (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $alertError = 'Username harus 3–50 karakter (huruf kecil, angka, titik, _, atau -).';
        } elseif (mb_strlen($password) < 6 || strlen($password) > 72) {
            $alertError = 'Password minimal 6 karakter dan maksimal 72 byte.';
        } elseif ($password !== $passwordConfirm) {
            $alertError = 'Konfirmasi password tidak cocok.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (nama_lengkap, username, password, role)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$nama_lengkap, $username, $passwordHash, $role]);
                $alertSuccess = 'Akun pengguna baru berhasil ditambahkan!';
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1062)
                    ? 'Username sudah terdaftar, gunakan username lain.'
                    : 'Gagal menambah akun pengguna.';
            }
        }
    } elseif ($action === 'edit') {
        $id              = (int)($_POST['id'] ?? 0);
        $nama_lengkap    = is_string($_POST['nama_lengkap'] ?? null) ? trim($_POST['nama_lengkap']) : '';
        $username        = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
        $role            = is_string($_POST['role'] ?? null) ? strtolower(trim($_POST['role'])) : '';
        $password        = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        $gantiPassword   = ($password !== '' || $passwordConfirm !== '');

        if ($id <= 0 || $nama_lengkap === '' || $username === '' || !in_array($role, $allowedRoles, true)) {
            $alertError = 'Data pengguna tidak lengkap untuk diperbarui.';
        } elseif (mb_strlen($nama_lengkap) < 3 || mb_strlen($nama_lengkap) > 100) {
            $alertError = 'Nama lengkap harus terdiri dari 3–100 karakter.';
        } elseif (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $alertError = 'Username harus 3–50 karakter (huruf kecil, angka, titik, _, atau -).';
        } elseif ($gantiPassword && (mb_strlen($password) < 6 || strlen($password) > 72)) {
            $alertError = 'Password baru minimal 6 karakter dan maksimal 72 byte.';
        } elseif ($gantiPassword && $password !== $passwordConfirm) {
            $alertError = 'Konfirmasi password baru tidak cocok.';
        } elseif ($id === $currentUserId && $role !== 'admin') {
            $alertError = 'Role akun sendiri yang sedang aktif tidak dapat diubah.';
        } else {
            try {
                $stmtCek = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $stmtCek->execute([$id]);

                if ($stmtCek->fetch(PDO::FETCH_ASSOC) === false) {
                    $alertError = 'Data pengguna tidak ditemukan.';
                } else {
                    if ($gantiPassword) {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            UPDATE users
                            SET nama_lengkap = ?, username = ?, password = ?, role = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$nama_lengkap, $username, $passwordHash, $role, $id]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE users
                            SET nama_lengkap = ?, username = ?, role = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$nama_lengkap, $username, $role, $id]);
                    }

                    $alertSuccess = $gantiPassword
                        ? 'Data pengguna dan password berhasil diperbarui!'
                        : 'Data pengguna berhasil diperbarui!';
                }
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1062)
                    ? 'Username sudah digunakan akun lain.'
                    : 'Gagal memperbarui data pengguna.';
            }
        }
    } elseif ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            $alertError = 'ID pengguna tidak valid.';
        } elseif ($id === $currentUserId) {
            $alertError = 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.';
        } else {
            try {
                $stmtCek = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $stmtCek->execute([$id]);

                if ($stmtCek->fetch(PDO::FETCH_ASSOC) === false) {
                    $alertError = 'Data pengguna tidak ditemukan.';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$id]);
                    $alertSuccess = 'Akun pengguna berhasil dihapus!';
                }
            } catch (PDOException $e) {
                $alertError = (($e->errorInfo[1] ?? null) === 1451)
                    ? 'Akun tidak dapat dihapus karena masih tercatat pada riwayat pendaftaran/kunjungan.'
                    : 'Gagal menghapus akun pengguna.';
            }
        }
    }
}

// ==========================================
// 2. READ DATA PENGGUNA (SEARCH, FILTER, PAGINATION)
// ==========================================
$search     = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$filterRole = is_string($_GET['role'] ?? null) ? strtolower(trim($_GET['role'])) : '';
$perPage    = 10;
$page       = max(1, (int)($_GET['page'] ?? 1));

$conditions = [];
$params     = [];

if ($search !== '') {
    $conditions[]   = "(nama_lengkap LIKE :kw1 OR username LIKE :kw2)";
    $kw             = '%' . $search . '%';
    $params[':kw1'] = $kw;
    $params[':kw2'] = $kw;
}

if ($filterRole !== '' && in_array($filterRole, $allowedRoles, true)) {
    $conditions[]    = "role = :role";
    $params[':role'] = $filterRole;
} else {
    $filterRole = '';
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Hitung total data sesuai filter
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM users $whereSql");
$stmtCount->execute($params);
$totalData  = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Ambil data pengguna tanpa menyertakan kolom password
$stmtList = $pdo->prepare("
    SELECT id, nama_lengkap, username, role, created_at
    FROM users
    $whereSql
    ORDER BY id DESC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $val) {
    $stmtList->bindValue($key, $val, PDO::PARAM_STR);
}
$stmtList->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtList->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtList->execute();
$userList = $stmtList->fetchAll(PDO::FETCH_ASSOC);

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
            <h5 class="fw-bold mb-1">Daftar Pengguna</h5>
            <p class="text-muted small mb-0">
                Total: <?= $totalData ?> akun terdaftar<?= ($search !== '' || $filterRole !== '') ? ' (hasil filter)' : '' ?>
            </p>
        </div>

<div class="d-flex gap-2 flex-wrap align-items-center">
            <!-- Form Search & Filter Role -->
            <form method="GET" class="d-flex gap-2 flex-wrap flex-sm-nowrap align-items-center">
                <input type="text" name="search" class="form-control form-control-sm"
                    style="width: 210px;"
                    placeholder="Cari nama atau username..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">

                <select name="role" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Semua Role</option>
                    <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="dokter" <?= $filterRole === 'dokter' ? 'selected' : '' ?>>Dokter</option>
                    <option value="petugas" <?= $filterRole === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                </select>

                <button type="submit" class="btn btn-sm btn-outline-primary" title="Cari / Filter">
                    <i class="bi bi-search"></i>
                </button>

                <?php if ($search !== '' || $filterRole !== ''): ?>
                    <a href="users.php" class="btn btn-sm btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </form>

            <button type="button" class="btn btn-sm text-white fw-semibold px-3 text-nowrap"
                style="background: linear-gradient(90deg, #57C9FC, #38B2F6);"
                data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-lg me-1"></i> Tambah Pengguna
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead>
                <tr class="text-muted small border-bottom">
                    <th>No</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Dibuat Pada</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($userList)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <?= ($search !== '' || $filterRole !== '') ? 'Data pengguna tidak ditemukan.' : 'Belum ada data pengguna.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($userList as $i => $row): ?>
                        <?php
                        $isSelf  = ((int)$row['id'] === $currentUserId);
                        $roleVal = strtolower((string)$row['role']);

                        $badgeClass = 'bg-secondary-subtle text-secondary-emphasis';
                        if ($roleVal === 'admin') {
                            $badgeClass = 'bg-primary-subtle text-primary-emphasis';
                        } elseif ($roleVal === 'dokter') {
                            $badgeClass = 'bg-success-subtle text-success-emphasis';
                        } elseif ($roleVal === 'petugas') {
                            $badgeClass = 'bg-info-subtle text-info-emphasis';
                        }

                        $tglRaw  = $row['created_at'] ?? '';
                        $tglTs   = $tglRaw !== '' ? strtotime($tglRaw) : false;
                        $tglShow = $tglTs !== false ? date('d/m/Y H:i', $tglTs) : '-';
                        ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="fw-medium">
                                <?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($isSelf): ?>
                                    <span class="badge rounded-pill bg-light text-muted border ms-1">Anda</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold text-primary">
                                <?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-1 fw-medium <?= $badgeClass ?>">
                                    <?= htmlspecialchars(ucfirst($roleVal), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-muted text-nowrap">
                                <?= htmlspecialchars($tglShow, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-edit"
                                    data-bs-toggle="modal" data-bs-target="#modalEdit"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-username="<?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-role="<?= htmlspecialchars($roleVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-is-self="<?= $isSelf ? '1' : '0' ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <?php if ($isSelf): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                        title="Tidak dapat menghapus akun yang sedang aktif">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php else: ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus akun pengguna ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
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
        if ($filterRole !== '') $queryParts[] = 'role=' . urlencode($filterRole);
        $extraQuery = !empty($queryParts) ? '&' . implode('&', $queryParts) : '';
        ?>
        <nav aria-label="Navigasi halaman pengguna" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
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

<!-- MODAL TAMBAH PENGGUNA -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow form-user">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="tambah">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Pengguna Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control form-control-sm"
                        minlength="3" maxlength="100"
                        placeholder="Contoh: Siti Rahmawati" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control form-control-sm"
                        minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}"
                        title="3–50 karakter (huruf, angka, titik, _, atau -)"
                        placeholder="Contoh: petugas_loket" autocomplete="off" required>
                    <div class="form-text">Otomatis disimpan dalam huruf kecil.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-select form-select-sm" required>
                        <option value="petugas">Petugas</option>
                        <option value="dokter">Dokter</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="row g-2 mb-1">
                    <div class="col-6">
                        <label class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm"
                            minlength="6" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirm" class="form-control form-control-sm"
                            minlength="6" maxlength="72" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="form-text">Minimal 6 karakter. Password disimpan terenkripsi (bcrypt).</div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #38B2F6;">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT PENGGUNA -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow form-user">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="modal-header border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold">Edit Akun Pengguna</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" id="edit-nama" class="form-control form-control-sm"
                        minlength="3" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" id="edit-username" class="form-control form-control-sm"
                        minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}"
                        title="3–50 karakter (huruf, angka, titik, _, atau -)" autocomplete="off" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                    <select name="role" id="edit-role" class="form-select form-select-sm" required>
                        <option value="petugas">Petugas</option>
                        <option value="dokter">Dokter</option>
                        <option value="admin">Admin</option>
                    </select>
                    <div id="edit-self-note" class="form-text text-warning d-none">
                        Akun ini sedang aktif digunakan. Role tidak dapat diubah dari Admin.
                    </div>
                </div>
                <div class="row g-2 mb-1">
                    <div class="col-6">
                        <label class="form-label fw-medium">Password Baru</label>
                        <input type="password" name="password" id="edit-password" class="form-control form-control-sm"
                            minlength="6" maxlength="72" autocomplete="new-password" placeholder="Opsional">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Konfirmasi Password</label>
                        <input type="password" name="password_confirm" id="edit-password-confirm" class="form-control form-control-sm"
                            minlength="6" maxlength="72" autocomplete="new-password" placeholder="Ulangi password">
                    </div>
                </div>
                <div class="form-text">Kosongkan kedua kolom password jika tidak ingin mengganti password.</div>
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
            document.getElementById('edit-id').value = btn.dataset.id;
            document.getElementById('edit-nama').value = btn.dataset.nama;
            document.getElementById('edit-username').value = btn.dataset.username;
            document.getElementById('edit-role').value = btn.dataset.role;
            document.getElementById('edit-password').value = '';
            document.getElementById('edit-password-confirm').value = '';

            const selfNote = document.getElementById('edit-self-note');
            if (btn.dataset.isSelf === '1') {
                selfNote.classList.remove('d-none');
            } else {
                selfNote.classList.add('d-none');
            }
        });
    });

    document.querySelectorAll('.form-user').forEach(form => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('input[type="text"]').forEach(input => {
                input.value = input.value.trim();
            });
        });
    });
</script>

<?php require_once '../../includes/footer.php'; ?>