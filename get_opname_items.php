<?php
// Endpoint AJAX: Mengambil sub-kategori (golongan) & item untuk Stok Opname

require_once 'config.php';
require_once __DIR__ . '/src/functions.php'; // Use absolute path
header('Content-Type: application/json'); // Set header JSON di awal

try {
    require_login(); // Panggil setelah header
} catch (Exception $e) {
    http_response_code(401); echo json_encode(['error' => 'Akses ditolak: ' . $e->getMessage()]); exit;
}

$action = $_GET['action'] ?? '';
$response_data = []; // Default response

try {
    if ($action == 'get_subkategori') {
        $kategori = $_GET['kategori'] ?? '';
        if (empty($kategori)) {
             $response_data = [];
        } else {
            // [PERBAIKAN] Tambahkan CONVERT pada WHERE clause untuk golongan
            $sql = "SELECT DISTINCT golongan FROM barang
                    WHERE CONVERT(kategori USING utf8) = ?
                    AND golongan IS NOT NULL
                    AND CONVERT(golongan USING utf8) != '' -- Pastikan bukan string kosong (utf8)
                    AND TRIM(CONVERT(golongan USING utf8)) != '' -- Pastikan bukan hanya spasi (utf8)
                    ORDER BY golongan ASC";
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                 error_log("Prepare failed (subkategori): " . $db->error);
                 throw new Exception("Gagal menyiapkan data golongan.");
            }
            $stmt->bind_param("s", $kategori);
            if(!$stmt->execute()){
                error_log("Execute failed (subkategori): " . $stmt->error);
                $stmt->close();
                throw new Exception("Gagal mengambil data golongan.");
            }
            $result = $stmt->get_result();
            $subKategoriList = [];
            if($result){
                while ($row = $result->fetch_assoc()) {
                    // Cek lagi di PHP untuk memastikan
                    if (isset($row['golongan']) && trim($row['golongan']) !== '') {
                        $subKategoriList[] = $row['golongan'];
                    }
                }
            } else {
                error_log("Get result failed (subkategori): " . $db->error);
            }
            $stmt->close();
            $response_data = $subKategoriList;
        }

    } elseif ($action == 'get_items') {
        // ... (Kode untuk action=get_items tetap sama seperti sebelumnya) ...
        $kategori = $_GET['kategori'] ?? ''; $sub_kategori_filter = $_GET['sub_kategori'] ?? ''; $lokasi = $_GET['lokasi'] ?? 'toko';
        if (empty($kategori)) throw new Exception("Kategori wajib.");
        if ($lokasi !== 'toko' && $lokasi !== 'gudang') throw new Exception("Lokasi invalid.");
        $kolom_stok_db = ($lokasi === 'gudang') ? 'gudang' : 'toko';
        $params = [$kategori]; $types = "s";
        $sql = "SELECT kode, nama, satuan, {$kolom_stok_db} as stok_db FROM barang WHERE CONVERT(kategori USING utf8) = ?";
        if (!empty($sub_kategori_filter)) { $sql .= " AND CONVERT(golongan USING utf8) = ?"; $params[] = $sub_kategori_filter; $types .= "s"; }
        $sql .= " ORDER BY nama ASC";
        $stmt = $db->prepare($sql);
        if (!$stmt) throw new Exception("Gagal siapkan item: " . $db->error);
        if (!empty($params)) { $stmt->bind_param($types, ...$params); }
        if(!$stmt->execute()){ $stmt->close(); throw new Exception("Gagal ambil item: " . $stmt->error); }
        $result = $stmt->get_result();
        $items = [];
        if($result){ while ($row = $result->fetch_assoc()) { $items[] = [ 'kode' => $row['kode'], 'nama' => $row['nama'], 'satuan' => $row['satuan'] ?? '', 'stok_db' => (int)$row['stok_db'] ]; } }
        $stmt->close();
        $response_data = $items;

    } else {
        throw new Exception("Aksi tidak valid.");
    }

    // Output JSON sukses
    echo json_encode($response_data);

} catch (Exception $e) {
    // Output JSON error
    if (http_response_code() < 400) { http_response_code(500); }
    echo json_encode(['error' => $e->getMessage()]);
}

$db->close();
exit;
?>