<?php
// Membutuhkan $db dari config.php
// Fungsi ini dipanggil dari _header.php, jadi $db seharusnya sudah ada
// if (!isset($db)) { require_once dirname(__DIR__) . '/config.php'; } // Path relatif dari src/

// Konstanta Z-score untuk Safety Stock (misal 95% = 1.65)
define('Z_SCORE_SAFETY_STOCK', 1.65);

// Fungsi untuk memulai session dengan pengaturan keamanan
function start_session_if_not_started() {
    if (session_status() == PHP_SESSION_NONE) {
        // Set session configuration
        $lifetime = 28800; // 8 jam
        $secure = isset($_SERVER['HTTPS']); // true jika HTTPS
        $httponly = true; // Prevent JavaScript access
        
        // Set session cookie parameters
        session_set_cookie_params([
            'lifetime' => $lifetime,  // 8 jam
            'path' => '/',
            'domain' => '',          // Current domain only
            'secure' => $secure,     // Secure in HTTPS
            'httponly' => $httponly  // Prevent JavaScript access
        ]);
        
        // Start session
        session_start([
            'cookie_lifetime' => $lifetime,
            'gc_maxlifetime' => $lifetime
        ]);
        
        // Regenerate session ID setiap 30 menit
        if (!isset($_SESSION['last_regeneration']) || 
            (time() - $_SESSION['last_regeneration']) > 1800) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
        
        // Initialize last activity time if not set
        if (!isset($_SESSION['last_activity'])) {
            $_SESSION['last_activity'] = time();
        }
    }
}

// Cek login dan simpan role ke session dengan validasi yang lebih baik
function require_login() {
    start_session_if_not_started();
    
    // Cek login status
    if (!isset($_SESSION['user_id'])) {
        session_unset();
        session_destroy();
        header('Location: index.php?error=' . urlencode('Silakan login terlebih dahulu.'));
        exit;
    }
    
    // Cek timeout setelah 8 jam tidak aktif
    $timeout = 28800; // 8 jam dalam detik
    if (!isset($_SESSION['last_activity']) || 
        (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        header('Location: index.php?error=' . urlencode('Sesi Anda telah berakhir karena tidak aktif. Silakan login kembali.'));
        exit;
    }
    
    // Update waktu aktivitas terakhir
    $_SESSION['last_activity'] = time();
    // Jika role belum ada di session, ambil dari DB (terjadi sekali setelah login)
    if (!isset($_SESSION['role'])) {
        global $db; // Ambil koneksi $db
        if ($db) {
            $user_id = $_SESSION['user_id'];
            $stmt = $db->prepare("SELECT role FROM users WHERE id_user = ?");
            if ($stmt) {
                 $stmt->bind_param("i", $user_id);
                 $stmt->execute();
                 $result = $stmt->get_result();
                 if($user = $result->fetch_assoc()) {
                     $_SESSION['role'] = $user['role'];
                 }
                 $stmt->close();
            }
        }
        // Jika gagal ambil role, default ke karyawan
        if (!isset($_SESSION['role'])) $_SESSION['role'] = 'karyawan'; // Default aman
    }
}

// Fungsi cek hak akses (role)
function check_role($allowed_roles) {
    require_login(); // Pastikan sudah login dulu
    $current_role = $_SESSION['role'] ?? 'karyawan'; // Ambil role dari session

    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles]; // Ubah string jadi array jika perlu
    }

    if (!in_array($current_role, $allowed_roles)) {
        // Jika tidak diizinkan, redirect
        header('Location: dashboard.php?error=' . urlencode('Anda tidak memiliki izin untuk mengakses halaman ini.'));
        exit;
    }
}


/**
 * Fungsi utama untuk menghitung semua metrik inventaris (EOQ, ROP, SS)
 */
function hitungMetrikInventaris($kode_barang, $db, $biaya_pesan, $lead_time, $persen_simpan_decimal, $interval_hari) {
    $metrics = [
        'D' => 0, 'S' => (float)$biaya_pesan, 'H' => 0, 'L' => (int)$lead_time,
        'd' => 0, 'SS' => 0, 'ROP' => 0, 'EOQ' => 0, 'hpp' => 0,
        'std_dev_harian' => 0, 'durasi_habis_hari' => 0
    ];
    $interval_hari = (int)$interval_hari;
    if ($interval_hari <= 0) $interval_hari = 1;

    // Gunakan CONVERT karena tabel barang mungkin latin1
    $stmt_barang = $db->prepare("SELECT hpp FROM barang WHERE CONVERT(kode USING utf8) = ?");
    $stmt_barang->bind_param("s", $kode_barang);
    $stmt_barang->execute();
    $res_barang = $stmt_barang->get_result();
    if ($res_barang->num_rows > 0) {
        $row_barang = $res_barang->fetch_assoc();
        $metrics['hpp'] = (float)$row_barang['hpp'];
    }
    $stmt_barang->close();

    $metrics['H'] = $metrics['hpp'] * (float)$persen_simpan_decimal;

    // Gunakan CONVERT karena tabel itempenjualan mungkin latin1
    $sql_penjualan = "
        SELECT SUM(ip.qty) as total_jual 
        FROM itempenjualan ip 
        JOIN penjualan p ON ip.kode = p.kode 
        WHERE ip.kode_barang = ? AND p.tanggal >= ?
    ";
    $stmt_penjualan = $db->prepare($sql_penjualan);
    $stmt_penjualan->bind_param("si", $kode_barang, $interval_hari);
    $stmt_penjualan->execute();
    $res_penjualan = $stmt_penjualan->get_result();
    $row_penjualan = $res_penjualan->fetch_assoc();
    $total_terjual_interval = (int)($row_penjualan['total_terjual'] ?? 0);
    $metrics['d'] = ($interval_hari > 0) ? $total_terjual_interval / $interval_hari : 0;
    $metrics['D'] = $metrics['d'] * 365;
    $stmt_penjualan->close();

    // Gunakan CONVERT
     $sql_std_dev = "
        SELECT STDDEV(daily_sales) AS std_dev_harian
        FROM (
            SELECT SUM(t1.qty) AS daily_sales
            FROM itempenjualan AS t1
            JOIN penjualan AS t2 ON t1.kode = t2.kode
            WHERE CONVERT(t1.kode_barang USING utf8) = ?
            AND t2.tanggal >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(t2.tanggal)
        ) AS daily_data
    ";
    $stmt_std_dev = $db->prepare($sql_std_dev);
    $stmt_std_dev->bind_param("si", $kode_barang, $interval_hari);
    $stmt_std_dev->execute();
    $res_std_dev = $stmt_std_dev->get_result();
    $row_std_dev = $res_std_dev->fetch_assoc();
    $metrics['std_dev_harian'] = (float)($row_std_dev['std_dev_harian'] ?? 0);
    $stmt_std_dev->close();

    // Perhitungan SS dengan nilai Z_SCORE
    $std_dev_lead_time = ($metrics['L'] > 0) ? sqrt($metrics['L']) * $metrics['std_dev_harian'] : 0;
    $metrics['SS'] = ceil(Z_SCORE_SAFETY_STOCK * $std_dev_lead_time);

    $metrics['ROP'] = ceil(($metrics['d'] * $metrics['L']) + $metrics['SS']);

    if ($metrics['H'] > 0 && $metrics['D'] > 0 && $metrics['S'] > 0) {
        $metrics['EOQ'] = ceil(sqrt((2 * $metrics['D'] * $metrics['S']) / $metrics['H']));
    } else {
        $metrics['EOQ'] = 0;
    }

    $metrics['durasi_habis_hari'] = 0;
    if ($metrics['d'] > 0 && $metrics['EOQ'] > 0) {
        $metrics['durasi_habis_hari'] = floor($metrics['EOQ'] / $metrics['d']);
    }

    return $metrics;
}

/**
 * Fungsi ringan untuk planner
 */
function getMetricsForPlanner($kode_barang, $db, $interval_hari_penjualan) {
     $metrics = [ 'd' => 0, 'stok_total' => 0 ];
    $interval_hari = (int)$interval_hari_penjualan;
    if ($interval_hari <= 0) $interval_hari = 1;

    // Gunakan CONVERT
    $stmt_barang = $db->prepare("SELECT (toko + gudang) AS stok FROM barang WHERE CONVERT(kode USING utf8) = ?");
    $stmt_barang->bind_param("s", $kode_barang);
    $stmt_barang->execute();
    $res_barang = $stmt_barang->get_result();
    if ($res_barang->num_rows > 0) {
        $metrics['stok_total'] = (int)$res_barang->fetch_assoc()['stok'];
    }
    $stmt_barang->close();

    // Gunakan CONVERT
    $sql_penjualan = "
        SELECT SUM(t1.qty) AS total_terjual
        FROM itempenjualan AS t1
        JOIN penjualan AS t2 ON t1.kode = t2.kode
        WHERE CONVERT(t1.kode_barang USING utf8) = ?
        AND t2.tanggal >= DATE_SUB(NOW(), INTERVAL ? DAY)
    ";
    $stmt_penjualan = $db->prepare($sql_penjualan);
    $stmt_penjualan->bind_param("si", $kode_barang, $interval_hari);
    $stmt_penjualan->execute();
    $res_penjualan = $stmt_penjualan->get_result();
    $row_penjualan = $res_penjualan->fetch_assoc();
    $total_terjual_interval = (int)($row_penjualan['total_terjual'] ?? 0);
     if ($interval_hari > 0) {
         $metrics['d'] = $total_terjual_interval / $interval_hari;
     } else {
         $metrics['d'] = 0;
     }
    $stmt_penjualan->close();

    return $metrics;
}

// --- Fungsi User ---
function tambahUser($username, $password, $nama_lengkap, $role, $db) {
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $hashed_password, $nama_lengkap, $role);
    if ($stmt->execute()) { return true; } else {
        if ($db->errno == 1062) { return "Error: Username '$username' sudah digunakan."; }
        return "Error: " . $stmt->error;
    }
    $stmt->close();
}

function gantiPassword($user_id, $old_password, $new_password, $db) {
    // Gunakan CONVERT jika tabel users latin1
    $stmt = $db->prepare("SELECT password_hash FROM users WHERE id_user = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 0) { return "Error: User tidak ditemukan."; }
    $user = $result->fetch_assoc();
    $hashed_password = $user['password_hash'];
    if (password_verify($old_password, $hashed_password)) {
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id_user = ?");
        $update_stmt->bind_param("si", $new_hashed_password, $user_id);
        if ($update_stmt->execute()) { return true; } else { return "Error: Gagal memperbarui password."; }
        $update_stmt->close();
    } else { return "Error: Password lama Anda salah."; }
    $stmt->close();
}
/**
 * Menghitung metrik inventaris (d, EOQ, ROP, SS) untuk SATU barang.
 * Ini adalah logic yang diekstrak dari calculate_barang.php
 * @param mysqli $db Koneksi database
 * @param string $kode_barang Kode barang
 * @param array $params Parameter [interval_hari, biaya_pesan, lead_time, persen_simpan, mode]
 * @return array Metrik yang dihitung
 */
function calculate_inventory_metrics($db, $kode_barang, $params) {
    // Ambil parameter dari array
    $interval_hari = (int)($params['interval_hari'] ?? 365);
    $biaya_pesan = (float)($params['biaya_pesan'] ?? 1500000);
    $lead_time = (int)($params['lead_time'] ?? 8);
    $persen_simpan = (float)($params['persen_simpan'] ?? 20);
    $persen_simpan_decimal = $persen_simpan / 100;
    $mode = $params['mode'] ?? 'rop'; // 'rop' atau 'planner'
    
    $result = [
        'kode' => $kode_barang,
        'eoq' => 0,
        'rop' => 0,
        'safety_stock' => 0,
        'permintaan_harian' => 0,
        'is_alert' => false
    ];

    // 1. Ambil data barang (HPP, Stok, Nama, Supplier, Satuan)
    $stmt_brg = $db->prepare("SELECT nama, hpp, (toko + gudang) as stok_total, supplier, satuan, kelas_abc FROM barang WHERE CONVERT(kode USING utf8) = ?");
    $stmt_brg->bind_param("s", $kode_barang);
    $stmt_brg->execute();
    $res_brg = $stmt_brg->get_result();
    if ($res_brg->num_rows == 0) return $result; // Skip jika barang tidak ada
    $barang = $res_brg->fetch_assoc();
    $stmt_brg->close();

    $result['nama'] = $barang['nama'];
    $result['supplier'] = $barang['supplier']; // Kita butuh ini untuk tabel ROP
    $result['satuan'] = $barang['satuan'];
    $result['stok_total'] = (int)$barang['stok_total'];
    $result['kelas_abc'] = $barang['kelas_abc'];
    
    $hpp = (float)$barang['hpp'];
    if ($hpp <= 0) $hpp = 0.1; // Hindari HPP 0

    // 2. Hitung Permintaan (Demand)
    $tgl_awal_D = date('Y-m-d', strtotime("-$interval_hari days"));
    $stmt_d = $db->prepare("SELECT SUM(jd.qty) as total_jual FROM jual_detail jd JOIN jual j ON jd.nonota = j.nonota WHERE jd.kode_barang = ? AND j.tanggal >= ?");
    $stmt_d->bind_param("ss", $kode_barang, $tgl_awal_D);
    $stmt_d->execute();
    $res_d = $stmt_d->get_result();
    $D = (float)($res_d->fetch_assoc()['total_jual'] ?? 0);
    $stmt_d->close();
    
    $d = ($D > 0) ? $D / $interval_hari : 0;
    $result['permintaan_harian'] = round($d, 2);

    // 3. Hitung EOQ
    $biaya_simpan_unit = $hpp * $persen_simpan_decimal;
    if ($biaya_simpan_unit <= 0) $biaya_simpan_unit = 0.1; // Hindari pembagian nol
    $demand_eoq = $D * (365 / $interval_hari);
    $eoq = ($demand_eoq > 0) ? sqrt((2 * $demand_eoq * $biaya_pesan) / $biaya_simpan_unit) : 0;
    $result['eoq'] = ceil($eoq);

    // 4. Hitung ROP (Gunakan rumus baru dari Poin 2)
    if ($mode === 'rop') {
        $std_dev_lead_time = sqrt($d * $lead_time);
        $safety_stock = ceil(Z_SCORE_SAFETY_STOCK * $std_dev_lead_time);
        $rop = ceil(($d * $lead_time) + $safety_stock);
        
        $result['rop'] = $rop;
        $result['safety_stock'] = $safety_stock;
        $result['is_alert'] = ($barang['stok_total'] <= $rop); // Cek apakah perlu pesan
    }
    
    return $result;
}
?>