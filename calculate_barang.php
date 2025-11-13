<?php
// Endpoint AJAX: Menghitung EOQ, ROP, Kebutuhan Target

require_once 'config.php';
require_once __DIR__ . '/src/functions.php'; // Use absolute path
header('Content-Type: application/json');

try {
    require_login(); // Pastikan login

    // Ambil parameter
    $mode = $_GET['mode'] ?? 'rop'; // 'rop' or 'planner'
    $kode_barang = $_GET['kode'] ?? '';
    $interval_hari = (int)($_GET['interval_hari'] ?? 365); // D
    $biaya_pesan = (float)($_GET['biaya_pesan'] ?? 1500000); // S (ROP/EOQ)
    $lead_time = (int)($_GET['lead_time'] ?? 8); // L (ROP)
    $persen_simpan = (float)($_GET['persen_simpan'] ?? 20); // % H (ROP/EOQ)
    $prediksi_hari = (int)($_GET['prediksi_hari'] ?? 30); // T (Planner)

    if (empty($kode_barang)) throw new Exception("Kode barang wajib.");
    if ($interval_hari <= 0) throw new Exception("Interval analisis penjualan (D) harus > 0.");
    if ($mode === 'rop' && ($biaya_pesan <= 0 || $lead_time < 0 || $persen_simpan <= 0)) throw new Exception("Parameter ROP/EOQ tidak valid.");
    if ($mode === 'planner' && $prediksi_hari <= 0) throw new Exception("Periode prediksi (T) harus > 0.");

    $result = ['kode' => $kode_barang];

    // 1. Ambil data barang (nama, satuan, HPP, stok, supplier)
    $stmt_barang = $db->prepare("SELECT nama, satuan, hpp, toko, gudang, supplier FROM barang WHERE CONVERT(kode USING utf8) = ?");
    if (!$stmt_barang) throw new Exception("DB Error (prepare barang): ".$db->error);
    $stmt_barang->bind_param("s", $kode_barang);
    if (!$stmt_barang->execute()) { $stmt_barang->close(); throw new Exception("DB Error (exec barang): ".$stmt_barang->error); }
    $res_barang = $stmt_barang->get_result();
    if ($res_barang->num_rows === 0) { $stmt_barang->close(); throw new Exception("Barang '$kode_barang' tidak ditemukan."); }
    $barang_data = $res_barang->fetch_assoc();
    $stmt_barang->close();

    $result['nama'] = $barang_data['nama'] ?? 'N/A';
    $result['satuan'] = $barang_data['satuan'] ?? '';
    $hpp = (float)($barang_data['hpp'] ?? 0);
    $stok_toko = (int)($barang_data['toko'] ?? 0);
    $stok_gudang = (int)($barang_data['gudang'] ?? 0);
    $stok_total = $stok_toko + $stok_gudang;
    $result['stok_total'] = $stok_total;
    // Ambil nama supplier jika perlu
    if (!empty($barang_data['supplier'])) {
         $stmt_supp = $db->prepare("SELECT nama FROM supplier WHERE CONVERT(kode USING utf8) = ?");
         if ($stmt_supp) {
             $stmt_supp->bind_param("s", $barang_data['supplier']);
             if ($stmt_supp->execute()) {
                 $res_supp = $stmt_supp->get_result();
                 $result['supplier'] = $res_supp->fetch_assoc()['nama'] ?? $barang_data['supplier'];
             }
             $stmt_supp->close();
         }
    } else { $result['supplier'] = 'N/A'; }


    // --- [PERUBAHAN] Kalkulasi Kebutuhan Harian (d) ---

    // 2. Hitung Total Penjualan (D) dalam interval
    $total_qty_terjual = 0;
    $sql_total_jual = "SELECT SUM(ip.qty) AS total_qty
                       FROM itempenjualan ip
                       JOIN penjualan p ON ip.kode = p.kode
                       WHERE CONVERT(ip.kode_barang USING utf8) = ?
                         AND p.tanggal >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";
    $stmt_total_jual = $db->prepare($sql_total_jual);
    if (!$stmt_total_jual) throw new Exception("DB Error (prepare total jual): ".$db->error);
    $stmt_total_jual->bind_param("si", $kode_barang, $interval_hari);
    if (!$stmt_total_jual->execute()) { $stmt_total_jual->close(); throw new Exception("DB Error (exec total jual): ".$stmt_total_jual->error); }
    $res_total_jual = $stmt_total_jual->get_result();
    $total_qty_terjual = (float)($res_total_jual->fetch_assoc()['total_qty'] ?? 0);
    $stmt_total_jual->close();
    $D = $total_qty_terjual; // Total Demand dalam periode interval

    // 3. Cari Tanggal Penjualan Pertama
    $tanggal_pertama = null;
    $hari_sejak_pertama = 0;
    $sql_tgl_pertama = "SELECT MIN(p.tanggal) AS tanggal_pertama
                        FROM itempenjualan ip
                        JOIN penjualan p ON ip.kode = p.kode
                        WHERE CONVERT(ip.kode_barang USING utf8) = ? AND ip.qty > 0";
    $stmt_tgl_pertama = $db->prepare($sql_tgl_pertama);
    if (!$stmt_tgl_pertama) throw new Exception("DB Error (prepare tgl pertama): ".$db->error);
    $stmt_tgl_pertama->bind_param("s", $kode_barang);
    if (!$stmt_tgl_pertama->execute()) { $stmt_tgl_pertama->close(); throw new Exception("DB Error (exec tgl pertama): ".$stmt_tgl_pertama->error); }
    $res_tgl_pertama = $stmt_tgl_pertama->get_result();
    $row_tgl_pertama = $res_tgl_pertama->fetch_assoc();
    $tanggal_pertama = $row_tgl_pertama['tanggal_pertama'] ?? null;
    $stmt_tgl_pertama->close();

    // 4. Hitung Hari Sejak Penjualan Pertama
    if ($tanggal_pertama) {
        $tgl1 = new DateTime($tanggal_pertama);
        $tgl_now = new DateTime(); // Tanggal hari ini
        // Pastikan tgl1 tidak di masa depan (safety check)
        if ($tgl1 <= $tgl_now) {
             $interval = $tgl_now->diff($tgl1);
             $hari_sejak_pertama = $interval->days + 1; // Termasuk hari pertama
        }
        // Jika tanggal pertama adalah hari ini, $interval->days = 0, jadi +1 = 1 hari. OK.
    }

    // 5. Tentukan Pembagi Efektif
    $pembagi = 1; // Default pembagi minimal 1 (jika belum terjual / hari_sejak_pertama = 0)
    if ($hari_sejak_pertama > 0) {
        $pembagi = min($interval_hari, $hari_sejak_pertama);
        $pembagi = max(1, $pembagi); // Pastikan minimal 1
    }

    // 6. Hitung Kebutuhan Harian (d)
    $d = ($pembagi > 0) ? ($D / $pembagi) : 0;
    $result['permintaan_harian'] = round($d, 2); // Simpan hasil 'd'

    // --- Akhir Perubahan Kalkulasi d ---


    // 7. Hitung EOQ, ROP, Kebutuhan Target (menggunakan 'd' baru)
    $biaya_simpan_unit = $hpp * ($persen_simpan / 100); // H
    $result['biaya_simpan_unit'] = round($biaya_simpan_unit, 2);

    // Hitung EOQ (selalu hitung, mungkin dipakai planner juga)
    $eoq = 0;
    if ($biaya_simpan_unit > 0 && $D > 0 && $biaya_pesan > 0) {
        // Gunakan D (permintaan total dalam interval) untuk EOQ
        $demand_eoq = $D * (365 / $interval_hari); // Proyeksikan D ke tahunan
        $eoq = sqrt((2 * $demand_eoq * $biaya_pesan) / $biaya_simpan_unit);
    }
    $result['eoq'] = ceil($eoq); // Bulatkan ke atas

    // Hitung ROP (jika mode ROP)
    if ($mode === 'rop') {
        // Safety Stock (contoh sederhana: 1 std deviasi, asumsikan std deviasi = sqrt(d*L))
        // Anda mungkin punya metode safety stock yang berbeda
        // $safety_stock = ceil(sqrt($d * $lead_time)); // versi lama
        // $rop = ceil(($d * $lead_time) + $safety_stock); // versi lama
        $std_dev_lead_time = sqrt($d * $lead_time);
        $safety_stock = ceil(Z_SCORE_SAFETY_STOCK * $std_dev_lead_time); 
        $rop = ceil(($d * $lead_time) + $safety_stock);
        $result['rop'] = $rop;
        $result['safety_stock'] = $safety_stock;
        $result['is_alert'] = ($stok_total <= $rop); // Cek apakah perlu pesan
    }

    // Hitung Kebutuhan Target & Rekomendasi Pesan (jika mode Planner)
    if ($mode === 'planner') {
        $kebutuhan_target = ceil($d * $prediksi_hari);
        $result['kebutuhan_target'] = $kebutuhan_target;
        $rekomendasi_pesan = max(0, $kebutuhan_target - $stok_total); // Pesan jika kurang dari target
        $result['rekomendasi_pesan'] = ceil($rekomendasi_pesan); // Bulatkan ke atas
    }

    // 8. Kirim Hasil
    echo json_encode($result);

} catch (Exception $e) {
    // Tangani error
    error_log("Calculate Barang Error: " . $e->getMessage()); // Log error detail
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => $e->getMessage()]);
}

$db->close();
exit;
?>