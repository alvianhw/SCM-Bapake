<?php
// File: get_rop_alert_bulk.php
// (VERSI PERBAIKAN FINAL - DENGAN CONVERT UTF8 PADA 'IN' DAN 'SELECT')

require_once 'config.php';
require_once __DIR__ . '/src/functions.php'; // Pastikan functions.php ada di 'src'
header('Content-Type: application/json');

// Helper untuk format angka
function format_num($num) {
    return round($num, 2);
}

try {
    require_login();
    check_role('admin');

    // 1. Ambil semua parameter GET
    $interval_hari = (int)($_GET['interval_hari'] ?? 365);
    $biaya_pesan = (float)($_GET['biaya_pesan'] ?? 1500000);
    $lead_time = (int)($_GET['lead_time'] ?? 8);
    $persen_simpan_decimal = (float)($_GET['persen_simpan'] ?? 20) / 100.0;
    
    $filter_type = $_GET['filter_type'] ?? 'kategori';
    $kategori_terpilih = $_GET['kategori'] ?? '';
    $sub_kategori_terpilih = $_GET['sub_kategori'] ?? '';
    $supplier_terpilih = $_GET['supplier'] ?? '';

    $tgl_awal_D = date('Y-m-d', strtotime("-$interval_hari days"));

    // 2. [QUERY 1: Mengambil Data Barang]
    // (Query ini sudah benar dengan CONVERT pada Kategori/Supplier)
    $params_sql = [];
    $types_sql = "";
    $sql_barang = "SELECT 
                       b.kode, b.nama, b.satuan, b.kelas_abc,
                       (b.toko + b.gudang) as stok_total, 
                       b.hpp,
                       s.nama as supplier_nama
                   FROM barang b
                   LEFT JOIN supplier s ON b.supplier = s.kode
                   WHERE 1=1";

    if ($filter_type == 'kategori' && !empty($kategori_terpilih)) {
        $sql_barang .= " AND CONVERT(b.kategori USING utf8) = ?";
        $params_sql[] = $kategori_terpilih;
        $types_sql .= "s";
        if (!empty($sub_kategori_terpilih)) {
            $sql_barang .= " AND CONVERT(b.golongan USING utf8) = ?";
            $params_sql[] = $sub_kategori_terpilih;
            $types_sql .= "s";
        }
    } elseif ($filter_type == 'supplier' && !empty($supplier_terpilih)) {
        $sql_barang .= " AND CONVERT(b.supplier USING utf8) = ?";
        $params_sql[] = $supplier_terpilih;
        $types_sql .= "s";
    } else {
        throw new Exception("Filter Kategori atau Supplier wajib dipilih.");
    }
    $sql_barang .= " AND b.hpp > 0 AND (b.toko + b.gudang) > 0";
    $sql_barang .= " ORDER BY b.nama ASC";

    $stmt_list = $db->prepare($sql_barang);
    if (!empty($params_sql)) {
        $stmt_list->bind_param($types_sql, ...$params_sql);
    }
    $stmt_list->execute();
    $result_list = $stmt_list->get_result();
    $barang_list = $result_list->fetch_all(MYSQLI_ASSOC);
    $stmt_list->close();

    if (empty($barang_list)) {
        echo json_encode(['success' => true, 'alerts' => [], 'count' => 0]);
        exit;
    }

    // 3. Siapkan daftar kode untuk query 'IN'
    $kode_list = [];
    foreach ($barang_list as $barang) {
        $kode_list[] = $barang['kode']; // $barang['kode'] sudah utf8
    }
    $placeholders = implode(',', array_fill(0, count($kode_list), '?'));
    
    // 4. [QUERY 2: Mengambil Data Penjualan (BULK)]
    //
    // [PERBAIKAN] Tambahkan CONVERT di 'SELECT' dan 'WHERE'
    //
    $sql_jual = "SELECT 
                     CONVERT(ip.kode_barang USING utf8) as kode_barang_utf8, 
                     SUM(ip.qty) as total_jual
                 FROM itempenjualan ip 
                 JOIN penjualan p ON ip.kode = p.kode 
                 WHERE p.tanggal >= ? AND CONVERT(ip.kode_barang USING utf8) IN ($placeholders)
                 GROUP BY kode_barang_utf8"; // Group by field yang sudah di-CONVERT

    $params_jual = $kode_list;
    array_unshift($params_jual, $tgl_awal_D);
    $types_jual = "s" . str_repeat('s', count($kode_list));
    
    $stmt_jual = $db->prepare($sql_jual);
    $stmt_jual->bind_param($types_jual, ...$params_jual);
    $stmt_jual->execute();
    $result_jual = $stmt_jual->get_result();
    
    // Buat lookup map untuk penjualan
    $sales_lookup = [];
    while ($row = $result_jual->fetch_assoc()) {
        // [PERBAIKAN] Gunakan key 'kode_barang_utf8'
        $sales_lookup[$row['kode_barang_utf8']] = (float)$row['total_jual'];
    }
    $stmt_jual->close();
    
    // 5. [PERBAIKAN] Loop di PHP (TANPA PANGGILAN DB)
    $alerts = [];
    foreach ($barang_list as $barang) {
        $hpp = (float)$barang['hpp'];
        if ($hpp <= 0) $hpp = 0.1; 

        // [PERBAIKAN] Pencocokan sekarang aman: (utf8 key) == (utf8 key)
        $D = $sales_lookup[$barang['kode']] ?? 0;
        
        $d = ($D > 0) ? $D / $interval_hari : 0; 
        
        $biaya_simpan_unit = $hpp * $persen_simpan_decimal;
        if ($biaya_simpan_unit <= 0) $biaya_simpan_unit = 0.1;
        $demand_eoq = $D * (365 / $interval_hari);
        $eoq = ($demand_eoq > 0) ? sqrt((2 * $demand_eoq * $biaya_pesan) / $biaya_simpan_unit) : 0;
        
        $z_score = defined('Z_SCORE_SAFETY_STOCK') ? Z_SCORE_SAFETY_STOCK : 1.65;
        $ss = $z_score * $d * sqrt($lead_time); 
        $rop = ($d * $lead_time) + $ss;
        
        $stok_total = (float)$barang['stok_total'];

        if ($stok_total < $rop) {
            $alerts[] = [
                'nama' => $barang['nama'],
                'kelas_abc' => $barang['kelas_abc'],
                'supplier' => $barang['supplier_nama'],
                'stok_total' => format_num($stok_total),
                'rop' => format_num($rop),
                'eoq' => ceil($eoq),
                'satuan' => $barang['satuan']
            ];
        }
    }

    echo json_encode(['success' => true, 'alerts' => $alerts, 'count' => count($barang_list)]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>