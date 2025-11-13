<?php
// File: ajax_run_abc.php
// (FILE BARU UNTUK BACKEND ANALISIS ABC)

// Muat konfigurasi dan pastikan admin
require_once 'config.php';
require_once 'src/functions.php';
require_login();
check_role('admin');

// Set header ke JSON
header('Content-Type: application/json');

$start_time = microtime(true);
$item_count = 0;

try {
    // (Opsional) Set barang yang tidak relevan ke 'C'
    $db->query("UPDATE barang SET kelas_abc = 'C' WHERE (toko + gudang) <= 0 OR hpp <= 0");

    // 1. Buat tabel sementara
    $db->query("CREATE TEMPORARY TABLE IF NOT EXISTS abc_calc (
        kode VARCHAR(50) PRIMARY KEY,
        nilai_item DECIMAL(20, 2),
        INDEX idx_nilai (nilai_item)
    ) ENGINE=InnoDB");
    
    // Kosongkan tabel
    $db->query("TRUNCATE TABLE abc_calc");

    // 2. Isi tabel sementara (Hanya barang relevan)
    // [PERBAIKAN] Kita tambahkan HINT untuk 'idx_hpp' yang akan kita buat
    $sql_insert = "INSERT INTO abc_calc (kode, nilai_item)
                   SELECT kode, (hpp * (toko + gudang)) as nilai_item
                   FROM barang USE INDEX(idx_hpp)
                   WHERE (toko + gudang) > 0 AND hpp > 0";
    if (!$db->query($sql_insert)) {
        throw new Exception("Gagal mengisi tabel kalkulasi: " . $db->error);
    }
    
    $item_count = $db->affected_rows;
    if ($item_count == 0) {
        throw new Exception("Tidak ada barang dengan stok dan HPP valid untuk dianalisis.");
    }

    // 3. Dapatkan Total Nilai & Set Variabel SQL
    $db->query("SET @total_nilai := (SELECT SUM(nilai_item) FROM abc_calc)");
    $db->query("SET @running_sum := 0");

    // 4. SATU QUERY AJAIB (Update-Join)
    $sql_update_join = "
        UPDATE barang b
        JOIN (
            SELECT
                kode,
                (@running_sum := @running_sum + nilai_item) AS kumulatif,
                (@running_sum / @total_nilai) * 100 AS persen_kumulatif
            FROM
                abc_calc
            ORDER BY
                nilai_item DESC
        ) c ON b.kode = c.kode
        SET
            b.kelas_abc = CASE
                WHEN c.persen_kumulatif <= 80 THEN 'A'
                WHEN c.persen_kumulatif <= 95 THEN 'B'
                ELSE 'C'
            END;
    ";
    
    if (!$db->query($sql_update_join)) {
        throw new Exception("Gagal menjalankan UPDATE-JOIN: " . $db->error);
    }
    
    $db->query("DROP TEMPORARY TABLE abc_calc");
    $waktu_proses = microtime(true) - $start_time;

    // Kirim respon SUKSES
    echo json_encode([
        'success' => true,
        'message' => 'Analisis ABC Selesai!',
        'item_count' => $item_count,
        'waktu_proses' => number_format($waktu_proses, 2)
    ]);

} catch (Exception $e) {
    $db->query("DROP TEMPORARY TABLE IF EXISTS abc_calc");
    // Kirim respon GAGAL
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($db)) $db->close();
}
?>