<?php
// Nonaktifkan batas waktu eksekusi
set_time_limit(0);

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION SETTINGS
|--------------------------------------------------------------------------
|
| Masukkan detail koneksi database MySQL/MariaDB Anda di sini.
|
*/
$db_host = 'localhost';     // Biasanya 'localhost' atau '127.0.0.1'
$db_user = 'root';          // Username database Anda
$db_pass = '';              // Password database Anda (kosongkan jika tidak ada)
$db_name = 'toko_1_3'; // Ganti dengan nama database Anda

// Nonaktifkan batas waktu eksekusi untuk operasi panjang
set_time_limit(0);

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Membuat koneksi dengan error handling yang lebih baik
try {
    $db = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    // Cek koneksi
    if ($db->connect_error) {
        throw new Exception("Koneksi database gagal: (" . $db->connect_errno . ") " . $db->connect_error);
    }
    
    // Set karakter set ke utf8 (penting untuk konsistensi)
    if (!$db->set_charset("utf8")) {
        throw new Exception("Error setting character set utf8: " . $db->error);
    }
} catch (Exception $e) {
    // Log error untuk administrator
    error_log($e->getMessage());
    die("Terjadi kesalahan dalam koneksi database. Silakan hubungi administrator.");
}

// Fungsi untuk memastikan koneksi DB tetap aktif
function check_db_connection() {
    global $db;
    if (isset($db)) {
        try {
            if (!$db->ping()) {
                $db->close();
                throw new Exception("Koneksi database terputus.");
            }
            return true;
        } catch (Exception $e) {
            error_log("Error checking DB connection: " . $e->getMessage());
            return false;
        }
    }
    return false;
}

// Fungsi untuk sanitasi input
function sanitize_input($data) {
    global $db;
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    if (isset($db)) {
        return $db->real_escape_string(trim($data));
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Konstanta aplikasi
define('APP_VERSION', '1.3.0');
define('DATE_FORMAT', 'Y-m-d H:i:s');
define('DEFAULT_TIMEZONE', 'Asia/Jakarta');
?>