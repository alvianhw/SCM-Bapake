<?php
require_once '../config.php'; // Koneksi DB ($db)

echo "<h1>Instalasi Database Awal</h1>";

/* -------------------------------------------------------
| 1. TABEL USERS
------------------------------------------------------- */
echo "<h2>1️⃣ Instalasi Tabel Users</h2>";

$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Buat tabel users jika belum ada
$sql_create_users = "
CREATE TABLE IF NOT EXISTS users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE COLLATE utf8_general_ci,
  password_hash VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(255) COLLATE utf8_general_ci
) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
";

if ($db->query($sql_create_users) === TRUE) {
    echo "<p>✅ Tabel 'users' berhasil dibuat atau sudah ada.</p>";

    $db->query("ALTER TABLE users MODIFY username VARCHAR(100) NOT NULL UNIQUE COLLATE utf8_general_ci");
    $db->query("ALTER TABLE users MODIFY nama_lengkap VARCHAR(255) COLLATE utf8_general_ci");
    echo "<p>Kolasi kolom telah dipastikan utf8_general_ci.</p>";

    // Tambahkan kolom role jika belum ada
    $check_column = $db->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($check_column->num_rows == 0) {
        $sql_add_role = "
        ALTER TABLE users
        ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'karyawan' COMMENT 'Hak akses: admin, karyawan' AFTER nama_lengkap;
        ";
        if ($db->query($sql_add_role) === TRUE) {
            echo "<p>Kolom 'role' berhasil ditambahkan.</p>";
            $db->query("ALTER TABLE users ADD INDEX idx_role (role)");
        } else {
            echo "<p style='color:red;'>Gagal menambahkan kolom 'role': " . $db->error . "</p>";
        }
    } else {
        echo "<p>Kolom 'role' sudah ada, dilewati.</p>";
    }

    // Tambahkan user admin default jika belum ada
    $check_admin = $db->query("SELECT * FROM users WHERE username = '$username'");
    if ($check_admin === FALSE) {
        echo "<p style='color:red;'>Gagal menjalankan SELECT: " . $db->error . "</p>";
    } elseif ($check_admin->num_rows == 0) {
        $sql_insert_admin = "
        INSERT INTO users (username, password_hash, nama_lengkap, role)
        VALUES ('$username', '$hashed_password', 'Administrator Toko', 'admin');
        ";
        if ($db->query($sql_insert_admin) === TRUE) {
            echo "<p>✅ User default berhasil dibuat:</p>";
            echo "<ul><li>Username: <strong>admin</strong></li><li>Password: <strong>admin123</strong></li></ul>";
        } else {
            echo "<p style='color:red;'>Gagal menambahkan user admin: " . $db->error . "</p>";
        }
    } else {
        echo "<p>User 'admin' sudah ada, dilewati.</p>";
    }

    $db->query("UPDATE users SET role = 'admin' WHERE id_user = 1");
    echo "<p>User dengan ID=1 ditetapkan sebagai admin.</p>";
} else {
    echo "<p style='color:red;'>Gagal membuat tabel 'users': " . $db->error . "</p>";
}


/* -------------------------------------------------------
| 2. TABEL LOG OPNAME
------------------------------------------------------- */
echo "<h2>2️⃣ Instalasi Tabel Log Opname</h2>";

$sql_create_log_opname = "
CREATE TABLE IF NOT EXISTS `log_opname` (
  `id_log` INT(11) NOT NULL AUTO_INCREMENT,
  `sesi_opname_id` VARCHAR(50) NULL DEFAULT NULL COMMENT 'ID unik untuk sesi opname',
  `tanggal_cek` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_cek` INT(11) NULL DEFAULT NULL,
  `username_cek` VARCHAR(50) NULL DEFAULT NULL,
  `kode_barang` VARCHAR(255) NOT NULL,
  `nama_barang` VARCHAR(255) NULL DEFAULT NULL,
  `satuan` VARCHAR(50) NULL DEFAULT NULL,
  `stok_db` INT(11) NULL DEFAULT 0,
  `stok_lapangan` INT(11) NULL DEFAULT 0,
  `selisih` INT(11) NULL DEFAULT 0,
  PRIMARY KEY (`id_log`),
  INDEX `idx_sesi` (`sesi_opname_id`),
  INDEX `idx_tanggal` (`tanggal_cek`),
  INDEX `idx_barang` (`kode_barang`)
)
COLLATE='utf8_general_ci'
ENGINE=InnoDB;
";

if ($db->query($sql_create_log_opname)) {
    echo "<p>✅ Tabel <b>log_opname</b> berhasil dibuat atau sudah ada.</p>";

    $check_lokasi = $db->query("SHOW COLUMNS FROM log_opname LIKE 'lokasi_cek'");
    if ($check_lokasi->num_rows == 0) {
        $sql_alter_lokasi = "
        ALTER TABLE `log_opname`
        ADD COLUMN `lokasi_cek` VARCHAR(10) NULL DEFAULT NULL COMMENT 'Lokasi stok (Toko/Gudang)' AFTER `satuan`;
        ";
        if ($db->query($sql_alter_lokasi)) {
            echo "<p>✅ Kolom <b>lokasi_cek</b> berhasil ditambahkan.</p>";
        } else {
            echo "<p style='color:red;'>❌ Error menambahkan kolom lokasi_cek: " . $db->error . "</p>";
        }
    } else {
        echo "<p>ℹ️ Kolom <b>lokasi_cek</b> sudah ada, dilewati.</p>";
    }
} else {
    echo "<p style='color:red;'>❌ Error membuat tabel log_opname: " . $db->error . "</p>";
}


/* -------------------------------------------------------
| 3. TABEL LOG PENYESUAIAN STOK
------------------------------------------------------- */
echo "<h2>3️⃣ Instalasi Tabel Log Penyesuaian Stok</h2>";

// 🧨 Opsional: Hapus tabel lama jika ingin membuat ulang
// echo "<p style='color:orange;'>Menghapus tabel log_penyesuaian_stok jika ada (opsional)...</p>";
// $db->query("DROP TABLE IF EXISTS `log_penyesuaian_stok`;");

$sql_create_penyesuaian = "
CREATE TABLE IF NOT EXISTS `log_penyesuaian_stok` (
  `id_penyesuaian` INT(11) NOT NULL AUTO_INCREMENT,
  `waktu_penyesuaian` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_admin` INT(11) NULL DEFAULT NULL,
  `username_admin` VARCHAR(50) NULL DEFAULT NULL,
  `kode_barang` VARCHAR(255) NOT NULL,
  `lokasi_disesuaikan` VARCHAR(10) NULL DEFAULT NULL COMMENT 'toko/gudang',
  `stok_sebelum` INT(11) NULL DEFAULT NULL COMMENT 'Stok di tabel barang SEBELUM diubah',
  `stok_sesudah` INT(11) NULL DEFAULT NULL COMMENT 'Stok di tabel barang SESUDAH diubah (hasil opname)',
  `id_log_opname_ref` INT(11) NULL DEFAULT NULL COMMENT 'ID log opname yg jadi referensi',
  `kode_koreksi_ref` VARCHAR(25) NULL DEFAULT NULL COMMENT 'Kode KS-DDMMYYNNN yg digenerate',
  PRIMARY KEY (`id_penyesuaian`),
  INDEX `idx_admin` (`id_admin`),
  INDEX `idx_barang_penyesuaian` (`kode_barang`),
  INDEX `idx_waktu_penyesuaian` (`waktu_penyesuaian`),
  INDEX `idx_log_opname` (`id_log_opname_ref`),
  INDEX `idx_kode_koreksi` (`kode_koreksi_ref`)
)
COLLATE='utf8_general_ci'
ENGINE=InnoDB;
";

if ($db->query($sql_create_penyesuaian)) {
    echo "<p>✅ Tabel <b>log_penyesuaian_stok</b> berhasil dibuat atau sudah ada.</p>";
} else {
    echo "<p style='color:red;'>❌ Error membuat tabel log_penyesuaian_stok: " . $db->error . "</p>";
}


/* -------------------------------------------------------
| PENUTUP
------------------------------------------------------- */
echo "<hr><p style='color:red;'><strong>⚠️ Harap HAPUS file ini (install_tables.php) setelah instalasi selesai!</strong></p>";

$db->close();
?>
