<?php
// File: generate_dashboard_cache.php
// (VERSI PERBAIKAN FINAL v1.4 - DENGAN SEMUA QUERY LENGKAP + FIX COLLATIONS)

require_once 'config.php';
require_once __DIR__ . '/src/functions.php';
require_login(); // Pastikan login
check_role('admin'); // Hanya admin

try {
    // Inisialisasi struktur data
    $admin_data = [
        'kpi' => [
            'total_nilai_inventaris' => 0, 'item_stock_out' => 0,
            'selisih_opname' => 0, 'total_sku' => 0,
        ],
        'charts' => [
            'abc_value' => ['A' => 0, 'B' => 0, 'C' => 0, 'Lainnya' => 0],
            'abc_count' => ['A' => 0, 'B' => 0, 'C' => 0, 'Lainnya' => 0],
        ],
        'tables' => [ 
            'top_valuable' => [], 'top_stock_out_ab' => [], 
        ],
    ];

    // 1. KPI Admin: Total Nilai Inventaris
    $sql_kpi_1 = "SELECT SUM(hpp * (toko + gudang)) as total_value FROM barang WHERE hpp > 0 AND (toko + gudang) > 0";
    $admin_data['kpi']['total_nilai_inventaris'] = (float)($db->query($sql_kpi_1)->fetch_assoc()['total_value'] ?? 0);
    
    // 2. KPI Admin: Item Stok Habis (Total)
    $sql_kpi_2 = "SELECT COUNT(*) as total_stock_out FROM barang WHERE (toko + gudang) <= 0";
    $admin_data['kpi']['item_stock_out'] = (int)($db->query($sql_kpi_2)->fetch_assoc()['total_stock_out'] ?? 0);
    
    // 3. KPI Admin: Total Selisih Opname (Belum Disesuaikan)
    // [FIX 1] Tambahkan CONVERT() pada JOIN, untuk jaga-jaga
    $sql_kpi_3 = "SELECT SUM(lo.selisih) as total_selisih
                  FROM log_opname lo
                  LEFT JOIN log_penyesuaian_stok lps ON CONVERT(lo.id_log USING utf8) = CONVERT(lps.id_log_opname_ref USING utf8)
                  WHERE lo.selisih != 0 AND lps.id_log_opname_ref IS NULL";
    $admin_data['kpi']['selisih_opname'] = (int)($db->query($sql_kpi_3)->fetch_assoc()['total_selisih'] ?? 0);
    
    // 4. KPI Admin: Total SKU
    $sql_kpi_4 = "SELECT COUNT(*) as total_sku FROM barang";
    $admin_data['kpi']['total_sku'] = (int)($db->query($sql_kpi_4)->fetch_assoc()['total_sku'] ?? 0);

    // 5. [FIX 2] Data Chart ABC (Value & Count) - Perbaikan 'coalesce'
    $sql_charts = "SELECT 
                        COALESCE(CONVERT(kelas_abc USING utf8), 'Lainnya') as kelas,
                        SUM(hpp * (toko + gudang)) as total_nilai,
                        COUNT(*) as total_sku
                   FROM barang
                   WHERE hpp > 0 AND (toko + gudang) > 0
                   GROUP BY kelas";
    $result_charts = $db->query($sql_charts);
    if ($result_charts) {
        while ($row = $result_charts->fetch_assoc()) {
            $kelas = in_array($row['kelas'], ['A', 'B', 'C']) ? $row['kelas'] : 'Lainnya';
            $admin_data['charts']['abc_value'][$kelas] = (float)$row['total_nilai'];
            $admin_data['charts']['abc_count'][$kelas] = (int)$row['total_sku'];
        }
    }

    // 6. Data Tabel: 5 Barang Paling Bernilai (Aman)
    $sql_table_1 = "SELECT 
                        nama, 
                        (toko + gudang) as stok,
                        (hpp * (toko + gudang)) as nilai
                    FROM barang
                    WHERE hpp > 0 AND (toko + gudang) > 0
                    ORDER BY nilai DESC
                    LIMIT 5";
    $result_table_1 = $db->query($sql_table_1);
    if ($result_table_1) {
        $admin_data['tables']['top_valuable'] = $result_table_1->fetch_all(MYSQLI_ASSOC);
    }

    // 7. [FIX 3 & 4] Data Tabel: Stok Habis Kritis (Kelas A & B) - Perbaikan 'JOIN' dan 'IN'
    // INI ADALAH QUERY YANG HILANG DARI FILE ANDA
    // Perbaikan: gunakan CONVERT(... USING utf8) untuk memastikan kolasi konsisten pada operasi string (NULLIF / JOIN / WHERE)
    $sql_table_2 = "SELECT 
                        b.nama, 
                        COALESCE(NULLIF(CONVERT(TRIM(b.kelas_abc) USING utf8), ''), CONVERT('Lainnya' USING utf8)) as kelas_abc, 
                        s.nama as supplier_nama
                    FROM barang b
                    LEFT JOIN supplier s ON CONVERT(TRIM(b.supplier) USING utf8) = CONVERT(TRIM(s.kode) USING utf8)
                    WHERE (b.toko + b.gudang) <= 0
                    AND CONVERT(TRIM(b.kelas_abc) USING utf8) IN ('A', 'B')
                    ORDER BY kelas_abc ASC, b.nama ASC
                    LIMIT 10";
    $result_table_2 = $db->query($sql_table_2);
    if ($result_table_2 === false) {
        throw new Exception("Query gagal (top_stock_out_ab): " . $db->error);
    }
    $admin_data['tables']['top_stock_out_ab'] = $result_table_2->fetch_all(MYSQLI_ASSOC);
    
    // ----------------------------------------------------
    // Selesai Mengambil Data, Simpan ke Cache
    // ----------------------------------------------------

    $data_to_save = [
        'success' => true,
        'data' => [
            'type' => 'admin',
            'admin_data' => $admin_data
        ],
        'last_updated' => date('Y-m-d H:i:s')
    ];
    
    $cache_file = __DIR__ . '/dashboard_cache.json';
    if (!file_put_contents($cache_file, json_encode($data_to_save, JSON_PRETTY_PRINT))) {
        throw new Exception("Gagal menulis ke file cache. Periksa izin folder.");
    }

    header('Location: dashboard.php?cache_success=1');
    exit;

} catch (Exception $e) {
    $error_message = urlencode($e->getMessage());
    header("Location: dashboard.php?cache_error=1&message={$error_message}");
    exit;
}
?>