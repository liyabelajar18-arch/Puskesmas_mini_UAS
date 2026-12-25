
<?php
require_once __DIR__ . '/config/koneksi.php';

try {

    // Memastikan database yang digunakan
    $database = $pdo->query("SELECT DATABASE()")->fetchColumn();

    if ($database !== 'db_puskesmas') {
        exit("Database yang digunakan bukan db_puskesmas: " . $database);
    }

    // Membuat password terenkripsi
    $password = password_hash('admin123', PASSWORD_DEFAULT);

    // Memasukkan akun Admin
    $stmt = $pdo->prepare("
        INSERT INTO users
        (nama_lengkap, username, password, role)
        VALUES
        (:nama, :username, :password, :role)
    ");

    $stmt->execute([
        ':nama' => 'Administrator',
        ':username' => 'admin',
        ':password' => $password,
        ':role' => 'admin'
    ]);

    echo "Akun Admin berhasil dibuat!";

} catch (PDOException $e) {
    echo "Gagal membuat akun: " .
         htmlspecialchars($e->getMessage());
}
?>
