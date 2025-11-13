<?php
// Endpoint AJAX: Mengambil daftar barang (kode, nama, kelas_abc) berdasarkan filter

require_once 'config.php';
require_once 'src/functions.php'; // Butuh require_login
require_login();

header('Content-Type: application/json');

// Ambil parameter filter
$filter_type = $_GET['filter_type'] ?? 'kategori';
$kategori_terpilih = $_GET['kategori'] ?? '';
$supplier_terpilih = $_GET['supplier'] ?? ''; // KODE supplier
$sub_kategori_terpilih = $_GET['sub_kategori'] ?? '';

$params = [];
$types = "";
$barangList = [];
$sql = ""; // Inisialisasi SQL

try {
    if ($filter_type == 'kategori' && !empty($kategori_terpilih)) {
        // [MODIFIKASI] Tambahkan kelas_abc
        $sql = "SELECT kode, nama, kelas_abc FROM barang WHERE CONVERT(kategori USING utf8) = ?";
        $params = [$kategori_terpilih];
        $types = "s";
        // Tambahkan filter sub kategori jika ada
        if (!empty($sub_kategori_terpilih)) {
            $sql .= " AND CONVERT(golongan USING utf8) = ?";
            $params[] = $sub_kategori_terpilih;
            $types .= "s";
        }
    } elseif ($filter_type == 'supplier' && !empty($supplier_terpilih)) {
        // [MODIFIKASI] Tambahkan kelas_abc
        $sql = "SELECT kode, nama, kelas_abc FROM barang WHERE CONVERT(supplier USING utf8) = ?";
        $params = [$supplier_terpilih];
        $types = "s";
    } else {
        echo json_encode($barangList); exit; // Kirim kosong jika filter utama kosong
    }

    $sql .= " ORDER BY nama ASC";
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new Exception("DB error (prepare list): " . $db->error);

    // Bind hanya jika ada parameter
    if (!empty($params)) {
         $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
             // [MODIFIKASI] Sertakan kelas_abc
            $barangList[] = ['kode' => $row['kode'], 'nama' => $row['nama'], 'kelas_abc' => $row['kelas_abc'] ?? null];
        }
    }
    $stmt->close();
    echo json_encode($barangList);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error get_barang_list: " . $e->getMessage()); // Log error
    echo json_encode(['error' => $e->getMessage()]);
}

$db->close();
?>