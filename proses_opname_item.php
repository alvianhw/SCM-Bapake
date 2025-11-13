<?php
// Endpoint AJAX: Menyimpan hasil hitung 1 item opname

require_once 'config.php';
require_once 'src/functions.php'; // Butuh require_login
require_login(); // Pastikan user sudah login

header('Content-Type: application/json');

// Ambil data dari POST request
$action = $_POST['action'] ?? '';
$kode_barang = $_POST['kode_barang'] ?? '';
$stok_lapangan_str = $_POST['stok_lapangan'] ?? '';
$stok_db_str = $_POST['stok_db'] ?? ''; // Stok sistem dari data attribute
$sesi_opname_id = $_POST['sesi_opname_id'] ?? null;
$lokasi = $_POST['lokasi'] ?? null;

$response = ['success' => false, 'message' => 'Aksi tidak valid.'];

try {
    if ($action == 'save_item') {
        // Validasi input dasar
        if (empty($kode_barang) || $stok_lapangan_str === '' || !is_numeric($stok_lapangan_str) || (int)$stok_lapangan_str < 0 || empty($lokasi) || $stok_db_str === '' || !is_numeric($stok_db_str) ) {
            throw new Exception("Data input tidak valid.");
        }

        // Konversi ke integer
        $stok_lapangan = (int)$stok_lapangan_str;
        $stok_db = (int)$stok_db_str;
        $selisih = $stok_lapangan - $stok_db; // Hasilnya integer

        // Ambil info user yang sedang login
        $id_user_cek = $_SESSION['user_id'] ?? null;
        $username_cek = $_SESSION['username'] ?? null;

        // Ambil info barang (nama, satuan) dari database
        $stmt_barang = $db->prepare("SELECT nama, satuan FROM barang WHERE CONVERT(kode USING utf8) = ?");
        if(!$stmt_barang) throw new Exception("DB Error prepare barang: ".$db->error);
        $stmt_barang->bind_param("s", $kode_barang);
        $stmt_barang->execute();
        $res_barang = $stmt_barang->get_result();
        // Cek jika barang ditemukan
        if ($res_barang->num_rows === 0) {
            $nama_barang = 'BARANG TIDAK DIKENAL'; // Atau handle error lain
            $satuan = '-';
        } else {
            $barang_info = $res_barang->fetch_assoc();
            $nama_barang = $barang_info['nama'] ?? null;
            $satuan = $barang_info['satuan'] ?? null;
        }
        $stmt_barang->close();

        // Simpan ke log HANYA JIKA ADA SELISIH
        $log_message = "OK"; // Pesan default jika tidak ada selisih
        if ($selisih != 0) {
            $log_message = "Selisih $selisih tercatat"; // Pesan jika ada selisih

            // Query INSERT ke log_opname
            $sql_log = "INSERT INTO log_opname
                        (sesi_opname_id, id_user_cek, username_cek, kode_barang, nama_barang, satuan, lokasi_cek, stok_db, stok_lapangan, selisih)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; // 10 placeholders
            $stmt_log = $db->prepare($sql_log);
            if (!$stmt_log) throw new Exception("DB Error prepare log: " . $db->error);

            // [PERBAIKAN] Sesuaikan tipe data bind_param
            // sesi(s), id_user(i), username(s), kode(s), nama(s), satuan(s), lokasi(s), stok_db(i), stok_lapangan(i), selisih(i)
            $stmt_log->bind_param("sisssssiii", // Tipe data untuk selisih diubah ke 'i' (integer)
                $sesi_opname_id,
                $id_user_cek,
                $username_cek,
                $kode_barang,
                $nama_barang,
                $satuan,
                $lokasi,
                $stok_db,
                $stok_lapangan,
                $selisih // Variabel selisih (integer)
            );

            // Eksekusi query insert log
            if (!$stmt_log->execute()) {
                 // Sertakan error SQL jika gagal execute
                 throw new Exception("Gagal menyimpan log: (" . $stmt_log->errno . ") " . $stmt_log->error);
            }
            $stmt_log->close(); // Tutup statement log
        }

        // Jika berhasil (baik ada selisih maupun tidak)
        $response = ['success' => true, 'message' => $log_message, 'selisih' => $selisih];
    }

// Tangani jika terjadi exception/error
} catch (Exception $e) {
    http_response_code(500); // Set status HTTP ke 500
    $response = ['success' => false, 'message' => $e->getMessage()]; // Kirim pesan error
}

echo json_encode($response); // Kirim response JSON
$db->close(); // Tutup koneksi database
?>