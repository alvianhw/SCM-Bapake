<?php
require_once 'templates/_header.php'; // Includes config and functions
require_login();

// Get Session ID from URL
$sesi_opname_id = $_GET['sesi'] ?? null;

$log_data = [];
$error_message = '';

if (empty($sesi_opname_id)) {
    $error_message = "ID Sesi Opname tidak ditemukan di URL.";
} else {
    // Fetch log data FOR THIS SESSION (only discrepancies)
    $sql_log = "SELECT tanggal_cek, username_cek, kode_barang, nama_barang, satuan, lokasi_cek, stok_db, stok_lapangan, selisih
                FROM log_opname
                WHERE CONVERT(sesi_opname_id USING utf8) = ? AND selisih != 0
                ORDER BY nama_barang ASC";
    $stmt = $db->prepare($sql_log);
     if (!$stmt) {
          $error_message = "DB Error prepare: ".$db->error;
     } else {
        $stmt->bind_param("s", $sesi_opname_id);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $log_data[] = $row;
            }
        } else {
             $error_message = "DB Error execute: ".$stmt->error;
        }
        $stmt->close();

        // Check validity if no discrepancies found
        if (empty($log_data) && empty($error_message)) {
             $check_sesi_exists = $db->prepare("SELECT COUNT(*) as total FROM log_opname WHERE CONVERT(sesi_opname_id USING utf8) = ?");
             if($check_sesi_exists){
                  $check_sesi_exists->bind_param("s", $sesi_opname_id);
                  $check_sesi_exists->execute();
                  $res_check = $check_sesi_exists->get_result();
                  if ($res_check && $res_check->fetch_assoc()['total'] > 0) {
                       $error_message = "Tidak ditemukan selisih stok untuk sesi opname '$sesi_opname_id'.";
                  } else {
                      $error_message = "ID Sesi Opname '$sesi_opname_id' tidak valid atau tidak memiliki data log.";
                  }
                  $check_sesi_exists->close();
             } else {
                  $error_message = "Gagal memverifikasi ID Sesi.";
             }
        }
    }
}

$page_title = "Laporan Stok Opname Sesi";
?>

<div class="widget-container-grid" style="grid-template-columns: 1fr;">
    <section class="widget-container">
        <div class="widget-header-action">
             <h2><i class="fas fa-file-alt"></i> Laporan Selisih Stok Opname</h2>
             <?php if (!empty($log_data)): ?>
                <a href="export_opname_log.php?sesi=<?php echo urlencode($sesi_opname_id); ?>" class="btn-action export" target="_blank">
                    <i class="fas fa-file-excel"></i> Ekspor ke Excel
                </a>
             <?php endif; ?>
        </div>
        <p>Menampilkan hasil selisih stok untuk Sesi ID: <strong><?php echo htmlspecialchars($sesi_opname_id ?? 'Tidak Diketahui'); ?></strong></p>

        <?php if (!empty($error_message)): ?>
            <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
        <?php elseif (empty($log_data)): ?>
            <p class="status-aman">Tidak ditemukan selisih stok untuk sesi opname ini.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table-dashboard">
                    <thead><tr><th>Waktu Cek</th><th>Petugas</th><th>Kode</th><th>Nama</th><th>Satuan</th><th>Lokasi</th><th>Stok Sistem (Opname)</th><th>Stok Lapangan</th><th>Selisih</th></tr></thead>
                    <tbody>
                        <?php foreach ($log_data as $log): ?>
                            <tr class="status-peringatan">
                                <td><?php echo date('d M Y H:i', strtotime($log['tanggal_cek'])); ?></td><td><?php echo htmlspecialchars($log['username_cek'] ?? 'N/A'); ?></td><td><?php echo htmlspecialchars($log['kode_barang'] ?? 'N/A'); ?></td><td><?php echo htmlspecialchars($log['nama_barang'] ?? 'N/A'); ?></td><td><?php echo htmlspecialchars($log['satuan'] ?? 'N/A'); ?></td><td><?php echo htmlspecialchars(ucfirst($log['lokasi_cek'] ?? 'N/A')); ?></td><td><?php echo $log['stok_db'] ?? 'N/A'; ?></td><td><?php echo $log['stok_lapangan'] ?? 'N/A'; ?></td><td><strong><?php echo $log['selisih'] ?? 'N/A'; ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
             <?php if (($_SESSION['role'] ?? 'karyawan') === 'admin' && !empty($log_data)): // Show adjustment link only if there are discrepancies ?>
                 <div class="form-actions" style="margin-top: 20px;">
                    <a href="penyesuaian_stok.php?sesi=<?php echo urlencode($sesi_opname_id); ?>" class="btn-filter">
                        <i class="fas fa-edit"></i> Lanjut ke Penyesuaian Stok
                    </a>
                 </div>
             <?php endif; ?>
        <?php endif; ?>
         <div class="form-actions" style="margin-top: 20px;">
             <a href="stok_opname.php" class="btn-action cancel"><i class="fas fa-arrow-left"></i> Kembali ke Stok Opname</a>
         </div>
    </section>
</div>

<?php
require_once 'templates/_footer.php'; // Footer path
?>