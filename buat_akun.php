
<?php
require_once __DIR__ . '/config/koneksi.php';

$akun = [
    ['Administrator', 'admin', 'admin123', 'admin'],
    ['Dokter Puskesmas', 'dokter', 'dokter123', 'dokter'],
    ['Petugas Puskesmas', 'petugas', 'petugas123', 'petugas']
];

foreach ($akun as $data) {
    [$nama, $username, $password, $role] = $data;

    $cek = $pdo->prepare(
        "SELECT id_user FROM users WHERE username = ?"
    );
    $cek->execute([$username]);

    if ($cek->fetch()) {
        echo "Username $username sudah tersedia.<br>";
        continue;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (nama, username, password, role)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([$nama, $username, $hash, $role]);

    echo "Akun $username berhasil dibuat.<br>";
}
?>
