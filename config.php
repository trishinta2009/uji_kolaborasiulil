<?php
session_start();

// Koneksi ke database MySQL
$servername = "localhost";
$username = "root"; // default XAMPP
$password = ""; // default XAMPP
$dbname = "manajemen_keuangan";

// Membuat koneksi
$conn = new mysqli($servername, $username, $password, $dbname);

// Mengecek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Membuat tabel jika belum ada
$sql = "CREATE TABLE IF NOT EXISTS nasabah (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    nominal_hutang BIGINT NOT NULL,
    sisa_hutang BIGINT NOT NULL DEFAULT 0,
    jumlah_cicilan BIGINT NULL,
    status ENUM('lunas', 'belum') NOT NULL DEFAULT 'belum'
)";

if ($conn->query($sql) === TRUE) {
    // Cek dan add kolom sisa_hutang jika belum ada
    $cekColumn = $conn->query("SHOW COLUMNS FROM nasabah LIKE 'sisa_hutang'");
    if ($cekColumn->num_rows == 0) {
        $conn->query("ALTER TABLE nasabah ADD COLUMN sisa_hutang BIGINT NOT NULL DEFAULT 0");
    }
    // Cek dan add kolom jumlah_cicilan jika belum ada
    $cekCicilan = $conn->query("SHOW COLUMNS FROM nasabah LIKE 'jumlah_cicilan'");
    if ($cekCicilan->num_rows == 0) {
        $conn->query("ALTER TABLE nasabah ADD COLUMN jumlah_cicilan BIGINT NULL");
    }
    // Tabel berhasil dibuat atau sudah ada
} else {
    echo "Error membuat tabel: " . $conn->error;
}

// Membuat tabel user jika belum ada
$sqlUser = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
)";

if ($conn->query($sqlUser) === TRUE) {
    // Cek jika tabel kosong, insert user default
    $cekUser = $conn->query("SELECT COUNT(*) as count FROM users");
    $result = $cekUser->fetch_assoc();
    if ($result['count'] == 0) {
        $defaultPassword = password_hash('admin', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, password) VALUES ('admin', '$defaultPassword')");
    }
} else {
    echo "Error membuat tabel users: " . $conn->error;
}

// Membuat tabel pembayaran jika belum ada
$sqlBayar = "CREATE TABLE IF NOT EXISTS pembayaran (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nasabah_id INT(11) NOT NULL,
    jumlah_pembayaran BIGINT NOT NULL,
    tanggal_pembayaran DATE NOT NULL,
    FOREIGN KEY (nasabah_id) REFERENCES nasabah(id) ON DELETE CASCADE
)";

if ($conn->query($sqlBayar) === TRUE) {
    // Tabel berhasil dibuat atau sudah ada
} else {
    echo "Error membuat tabel pembayaran: " . $conn->error;
}
?>
