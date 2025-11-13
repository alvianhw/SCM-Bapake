<?php
require_once 'config.php';
require_once __DIR__ . '/src/functions.php'; // Use absolute path
header('Content-Type: application/json'); // Output selalu JSON

try {
    require_login(); // Pastikan login

    // Ambil data JSON dari body request
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true);

    // Validasi data input
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Format data JSON tidak valid.");
    }
    if (empty($data['sesi_opname_id']) || !isset($data['items']) || !is_array($data['items'])) { // Allow empty items array
        throw new Exception("Data sesi atau format item tidak lengkap.");
    }

    $sesi_opname_id = $data['sesi_opname_id'];
    $items_to_log = $data['items'];
    $id_user_cek = $_SESSION['user_id'] ?? null;
    $username_cek = $_SESSION['username'] ?? null;

    $items_processed_count = 0; // Hitung item yg diproses
    $items_with_discrepancy = 0; // Hitung item yg selisihnya tercatat

    // Mulai Transaksi
    $db->begin_transaction();

    try {
        // Prepare statement di luar loop
        $stmt_get_barang = $db->prepare("SELECT nama, satuan, toko, gudang FROM barang WHERE CONVERT(kode USING utf8) = ?");
        $stmt_insert_log = $db->prepare("INSERT INTO log_opname (sesi_opname_id, id_user_cek, username_cek, kode_barang, nama_barang, satuan, lokasi_cek, stok_db, stok_lapangan, selisih) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if (!$stmt_get_barang || !$stmt_insert_log) {
             throw new Exception("Gagal menyiapkan statement database: " . $db->error);
        }

        // Jika tidak ada item yang dikirim (misal filter kosong saat 'mulai hitung'), anggap sukses
        if (empty($items_to_log)) {
             $db->commit(); // Commit transaksi kosong
             echo json_encode([
                 'success' => true,
                 'message' => "Sesi opname $sesi_opname_id disimpan (tidak ada item).",
                 'items_logged' => 0
             ]);
             $db->close();
             exit;
        }


        foreach ($items_to_log as $item) {
            // Validasi data item minimal
            if (empty($item['kode_barang']) || !isset($item['stok_lapangan']) || !isset($item['stok_db_awal']) || empty($item['lokasi_cek'])) {
                 error_log("Data item tidak lengkap diterima: " . print_r($item, true));
                 continue; // Lewati item ini
            }

            $kode_barang = $item['kode_barang'];
            $lokasi_cek = $item['lokasi_cek'];
            $stok_lapangan = (float)$item['stok_lapangan'];
            $stok_db_awal = (float)$item['stok_db_awal'];
            $nama_barang_frontend = $item['nama_barang'] ?? $kode_barang;

            // 1. Ambil Stok Sistem TERKINI & info barang
            $stmt_get_barang->bind_param("s", $kode_barang);
            if (!$stmt_get_barang->execute()) { throw new Exception("Gagal ambil data barang $kode_barang: " . $stmt_get_barang->error); }
            $res_barang = $stmt_get_barang->get_result();
            if ($res_barang->num_rows === 0) { error_log("Barang $kode_barang hilang saat validasi."); continue; } // Lewati jika barang hilang
            $barang_data = $res_barang->fetch_assoc();
            $nama_barang_db = $barang_data['nama'] ?? 'N/A';
            $satuan_db = $barang_data['satuan'] ?? '';
            $stok_db_sekarang = ($lokasi_cek === 'toko') ? (float)$barang_data['toko'] : (float)$barang_data['gudang'];

            // 2. Bandingkan Stok Awal vs Stok Sekarang (Opsi A: Batalkan Jika Beda)
             $tolerance = 0.001;
            if (abs($stok_db_sekarang - $stok_db_awal) > $tolerance) {
                $db->rollback();
                http_response_code(409);
                echo json_encode([ 'success' => false, 'error' => 'Stok berubah', 'message' => "Stok $nama_barang_frontend ($kode_barang) berubah (Awal: $stok_db_awal, Kini: $stok_db_sekarang). Sesi dibatalkan.", 'item_kode' => $kode_barang, 'item_nama' => $nama_barang_frontend ]);
                // Tutup statement sebelum exit
                $stmt_get_barang->close(); $stmt_insert_log->close(); $db->close(); exit;
            }

            // 3. Hitung Selisih (berdasarkan stok awal)
            $selisih = $stok_lapangan - $stok_db_awal;

            // 4. [PERUBAHAN] Insert ke log_opname UNTUK SEMUA ITEM
            $stmt_insert_log->bind_param("sisssssddi", // Tipe data 'selisih' (i) di akhir
                $sesi_opname_id, $id_user_cek, $username_cek, $kode_barang,
                $nama_barang_db, $satuan_db, $lokasi_cek,
                $stok_db_awal, $stok_lapangan, $selisih // Simpan selisih (bisa 0)
            );
            if (!$stmt_insert_log->execute()) {
                throw new Exception("Gagal menyimpan log $kode_barang: " . $stmt_insert_log->error);
            }
            $items_processed_count++; // Tambah counter item yg diproses
            if (abs($selisih) > $tolerance) {
                 $items_with_discrepancy++; // Tambah counter jika ada selisih
            }
        }

        // Tutup statement setelah loop
        $stmt_get_barang->close();
        $stmt_insert_log->close();

        // Commit jika semua loop berhasil
        $db->commit();
        echo json_encode([
             'success' => true,
             'message' => "Sesi opname $sesi_opname_id disimpan ($items_processed_count item).",
             'items_logged' => $items_processed_count, // Total item yg diproses
             'items_discrepancy' => $items_with_discrepancy // Jumlah yg berselisih
        ]);

    } catch (Exception $inner_e) {
        $db->rollback();
        // Tutup statement jika mungkin masih terbuka
        try { if (isset($stmt_get_barang) && $stmt_get_barang->num_rows !== false) $stmt_get_barang->close(); } catch(Exception $ex) {}
        try { if (isset($stmt_insert_log) && $stmt_insert_log->errno !== false) $stmt_insert_log->close(); } catch(Exception $ex) {}
        throw $inner_e; // Lempar ulang error
    }

} catch (Exception $e) {
    if ($db->in_transaction) { $db->rollback(); } // Pastikan rollback jika error di luar try-catch transaksi
    error_log("Error proses_selesai_sesi: " . $e->getMessage());
    if (http_response_code() < 400) { http_response_code(500); }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$db->close();
exit;
?>