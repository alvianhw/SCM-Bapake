<?php
// File: templates/_master_karyawan.php
// (MODIFIKASI LENGKAP)

// Keamanan:
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Akses langsung dilarang.');
}

// Variabel $result_data didapat dari file pemanggil (ajax_get_barang_table.php)
?>

<div class="table-responsive">

    <table class="table-dashboard">
        <thead>
            <tr>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Harga Jual (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (isset($result_data) && $result_data->num_rows > 0): ?>
                <?php while ($brg = $result_data->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($brg['kode']); ?></td>
                        <td><?php echo htmlspecialchars($brg['nama']); ?></td>
                        <td>
                            <?php 
                            // Asumsi harga jual ada di kolom 'harga_toko'
                            echo number_format($brg['harga_toko'] ?? 0, 0, ',', '.'); 
                            ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align: center;">Tidak ada data barang yang cocok dengan filter.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>