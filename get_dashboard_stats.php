<?php
// File: get_dashboard_stats.php
// (VERSI PERBAIKAN DENGAN CACHE ADMIN)

require_once 'config.php';
require_once 'src/functions.php';

header('Content-Type: application/json');

function json_error($message, $code = 500) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

try {
    require_login(); 
    
    $role = $_SESSION['role'] ?? 'karyawan';
    $user_id = $_SESSION['user_id'] ?? null;
    
    // ======================================================
    // LOGIKA BARU UNTUK ADMIN: BACA DARI CACHE
    // ======================================================
    if ($role == 'admin') {
        $cache_file_path = __DIR__ . '/dashboard_cache.json';

        if (!file_exists($cache_file_path)) {
            // Jika cache tidak ada, kirim pesan error yang jelas
            json_error("Cache dashboard admin ('dashboard_cache.json') tidak ditemukan. Silakan jalankan 'Refresh Data Dashboard' dari halaman dashboard.", 404);
        }

        // Baca file cache dan kirimkan isinya langsung ke frontend
        // Kita tidak perlu decode-encode ulang, kirim apa adanya
        $cache_content = file_get_contents($cache_file_path);
        
        // Cek jika cache valid JSON (mungkin saja korup)
        $cache_data = json_decode($cache_content);
        if (json_last_error() !== JSON_ERROR_NONE) {
             json_error("Cache dashboard ('dashboard_cache.json') korup atau bukan JSON valid.", 500);
        }

        // Penting: Kita 'bungkus' data cache di dalam format yang 
        // diharapkan oleh dashboard.js
        $response_payload = [
            'success' => true,
            'data' => [
                'type' => 'admin',
                'admin_data' => $cache_data->data->admin_data // Ambil bagian admin_data dari cache
            ]
        ];
        
        echo json_encode($response_payload);
        exit;
    }

    // ======================================================
    // LOGIKA KARYAWAN (TETAP SAMA, SUDAH CEPAT)
    // ======================================================
    if ($role == 'karyawan') {
        
        // [PERBAIKAN] Menggunakan query BETWEEN yang cepat
        $today_start = date('Y-m-d') . ' 00:00:00';
        $today_end = date('Y-m-d') . ' 23:59:59';
        
        // 1. KPI Karyawan (Query ini sekarang sangat cepat berkat index)
        $kpi_query = $db->prepare("
            SELECT 
                COUNT(DISTINCT kode_barang) as total_cek,
                SUM(selisih) as total_selisih
            FROM log_opname
            WHERE id_user_cek = ? 
            AND tanggal_cek BETWEEN ? AND ?
        ");
        $kpi_query->bind_param("iss", $user_id, $today_start, $today_end);
        $kpi_query->execute();
        $kpi_data = $kpi_query->get_result()->fetch_assoc();
        
        // 2. Riwayat 5 Sesi Terakhir (Query ini juga cepat)
        $history_query = $db->prepare("
            SELECT 
                sesi_opname_id,
                MAX(tanggal_cek) as waktu_selesai,
                COUNT(DISTINCT kode_barang) as total_item_cek,
                SUM(selisih) as total_selisih
            FROM log_opname
            WHERE id_user_cek = ?
            GROUP BY sesi_opname_id
            ORDER BY waktu_selesai DESC
            LIMIT 5
        ");
        $history_query->bind_param("i", $user_id);
        $history_query->execute();
        $history_data = $history_query->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $response_data['karyawan_data'] = [
            'kpi' => [
                'total_cek' => $kpi_data['total_cek'] ?? 0,
                'total_selisih' => $kpi_data['total_selisih'] ?? 0,
            ],
            'riwayat' => $history_data
        ];
        
        echo json_encode(['success' => true, 'data' => ['type' => 'karyawan', 'karyawan_data' => $response_data['karyawan_data']]]);
    }

} catch (Exception $e) {
    json_error("Error server: " . $e->getMessage());
} finally {
    if (isset($db) && $db) {
        $db->close();
    }
}
?>