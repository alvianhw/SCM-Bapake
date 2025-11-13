<?php
require_once 'config.php';
require_once 'src/functions.php'; // Path ke functions
require_login();
check_role('admin'); // Hanya admin

$id_log = $_POST['id_log'] ?? 0;
// [BARU] Ambil parameter filter yg dikirim dari form sebelumnya
$current_url_params = $_POST['current_url_params'] ?? '';

// Bangun URL redirect kembali dengan filter yg sama
$redirect_url = 'penyesuaian_stok.php';
if (!empty($current_url_params)) {
    $redirect_url .= '?' . $current_url_params;
}
$separator = (strpos($redirect_url, '?') === false) ? '?' : '&'; // Tentukan pemisah parameter

if ($id_log <= 0) {
    header('Location: ' . $redirect_url . $separator . 'error=' . urlencode('ID Log Opname tidak valid.'));
    exit;
}

// Mulai transaksi
$db->begin_transaction();

try {
    // --- 1. Ambil Data Detail dari log_opname ---
    $stmt_log = $db->prepare("SELECT kode_barang, nama_barang, satuan, lokasi_cek, stok_db, stok_lapangan, selisih FROM log_opname WHERE id_log = ? AND selisih != 0");
    if (!$stmt_log) throw new Exception("Error prepare log data: " . $db->error);
    $stmt_log->bind_param("i", $id_log); $stmt_log->execute(); $res_log = $stmt_log->get_result();
    if ($res_log->num_rows === 0) throw new Exception("Data log ID $id_log tidak ditemukan/tidak berselisih.");
    $log_data = $res_log->fetch_assoc(); $stmt_log->close();

    $kode_barang = $log_data['kode_barang']; $nama_barang = $log_data['nama_barang']; $satuan = $log_data['satuan']; $lokasi = $log_data['lokasi_cek']; $stok_lapangan = $log_data['stok_lapangan']; $selisih = $log_data['selisih'];

    // --- 2. Ambil Stok Saat Ini & HPP dari tabel barang ---
    $kolom_stok_update = ($lokasi === 'gudang') ? 'gudang' : 'toko';
    $stmt_barang = $db->prepare("SELECT {$kolom_stok_update} AS stok_sebelum, hpp FROM barang WHERE CONVERT(kode USING utf8) = ?");
    if (!$stmt_barang) throw new Exception("Error prepare barang data: " . $db->error);
    $stmt_barang->bind_param("s", $kode_barang); $stmt_barang->execute(); $res_barang = $stmt_barang->get_result();
    if ($res_barang->num_rows === 0) throw new Exception("Barang '$kode_barang' tidak ditemukan.");
    $barang_data = $res_barang->fetch_assoc(); $stok_sebelum = $barang_data['stok_sebelum']; $hpp = $barang_data['hpp'] ?? 0; $stmt_barang->close();

    // --- 3. Generate Kode Koreksi (KS-DDMMYYNNN) ---
    $tanggal_kode = date('dmy'); $tanggal_db = date('Y-m-d');
    $stmt_urut = $db->prepare("SELECT MAX(CAST(SUBSTRING(kode, 10) AS UNSIGNED)) AS no_urut FROM koreksi WHERE tanggal = ?");
    if (!$stmt_urut) throw new Exception("Error prepare no urut: " . $db->error);
    $stmt_urut->bind_param("s", $tanggal_db); $stmt_urut->execute(); $res_urut = $stmt_urut->get_result(); $last_urut = $res_urut->fetch_assoc()['no_urut'] ?? 0;
    $new_urut = $last_urut + 1; $nomor_urut_str = str_pad($new_urut, 3, '0', STR_PAD_LEFT);
    $kode_koreksi = "KS-" . $tanggal_kode . $nomor_urut_str; $stmt_urut->close();

    // --- 4. Hitung Nilai Koreksi ---
    $nilai_koreksi = $selisih * $hpp;

    // --- 5. Insert ke Tabel `koreksi` ---
    $operator = $_SESSION['username'] ?? 'admin'; $jenis_koreksi = 'KOREKSI STOK';
    $stmt_koreksi = $db->prepare("INSERT INTO koreksi (kode, tanggal, jumlah, operator, lokasistok, jenis) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt_koreksi) throw new Exception("Error prepare koreksi: " . $db->error);
    $stmt_koreksi->bind_param("ssdsss", $kode_koreksi, $tanggal_db, $nilai_koreksi, $operator, $lokasi, $jenis_koreksi);
    if (!$stmt_koreksi->execute()) throw new Exception("Gagal insert koreksi: " . $stmt_koreksi->error); $stmt_koreksi->close();

    // --- 6. Insert ke Tabel `itemkoreksi` ---
    $alasan = 'Stok Opname'; $stok_db_opname = $log_data['stok_db'];
    $stmt_item = $db->prepare("INSERT INTO itemkoreksi (kode, kode_barang, nama_barang, satuan, stok_lalu, stok_kini, alasan, selisih, hpp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt_item) throw new Exception("Error prepare itemkoreksi: " . $db->error);
    $stmt_item->bind_param("ssssddsid", $kode_koreksi, $kode_barang, $nama_barang, $satuan, $stok_db_opname, $stok_lapangan, $alasan, $selisih, $hpp);
    if (!$stmt_item->execute()) throw new Exception("Gagal insert itemkoreksi: " . $stmt_item->error); $stmt_item->close();

    // --- 7. Insert ke Tabel `labarugi` ---
    $laba_rugi_val = 0 - $nilai_koreksi; $keterangan_lr = 'KOREKSI STOK OPNAME';
    $stmt_lr = $db->prepare("INSERT INTO labarugi (tanggal, kode, kode_barang, nama_barang, penjualan, hpp, diskon, labarugi, operator, keterangan) VALUES (?, ?, ?, ?, 0, ?, 0, ?, ?, ?)");
    if (!$stmt_lr) throw new Exception("Error prepare labarugi: " . $db->error);
    $stmt_lr->bind_param("ssssddss", $tanggal_db, $kode_koreksi, $kode_barang, $nama_barang, $nilai_koreksi, $laba_rugi_val, $operator, $keterangan_lr);
    if (!$stmt_lr->execute()) throw new Exception("Gagal insert labarugi: " . $stmt_lr->error); $stmt_lr->close();

    // --- 8. Update Stok Utama di tabel `barang` ---
    $stmt_update = $db->prepare("UPDATE barang SET {$kolom_stok_update} = ? WHERE CONVERT(kode USING utf8) = ?");
    if (!$stmt_update) throw new Exception("Error prepare update barang: " . $db->error);
    $stmt_update->bind_param("is", $stok_lapangan, $kode_barang);
    if (!$stmt_update->execute()) throw new Exception("Gagal update stok barang: " . $stmt_update->error); $stmt_update->close();

    // --- 9. Insert Log Penyesuaian (Audit Trail) ---
    $id_admin = $_SESSION['user_id'] ?? null; $username_admin = $_SESSION['username'] ?? null; $stok_sesudah = $stok_lapangan;
    $stmt_audit = $db->prepare("INSERT INTO log_penyesuaian_stok (id_admin, username_admin, kode_barang, lokasi_disesuaikan, stok_sebelum, stok_sesudah, id_log_opname_ref, kode_koreksi_ref) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt_audit) throw new Exception("Error prepare log penyesuaian: " . $db->error);
    $stmt_audit->bind_param("isssiiis", $id_admin, $username_admin, $kode_barang, $lokasi, $stok_sebelum, $stok_sesudah, $id_log, $kode_koreksi);
    if (!$stmt_audit->execute()) throw new Exception("Gagal insert log penyesuaian: " . $stmt_audit->error); $stmt_audit->close();

    // --- 10. Commit Transaksi ---
    $db->commit();
    header('Location: ' . $redirect_url . $separator . 'success=' . urlencode('Stok ' . $kode_barang . ' disesuaikan.'));

} catch (Exception $e) {
    // --- Rollback jika error ---
    $db->rollback();
    header('Location: ' . $redirect_url . $separator . 'error=' . urlencode('Gagal: ' . $e->getMessage()));
}

$db->close();
exit;
?>