<?php
// File: templates/_master_admin.php
// (MODIFIKASI LENGKAP)

// Keamanan:
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Akses langsung dilarang.');
}

// Variabel $result_data didapat dari master_barang.php
?>

<div class="table-responsive">

    <table class="table-dashboard">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Supplier</th>
                <th>Satuan</th>
                <th>Stok Total</th>
                <th>HPP (Rp)</th>
                <th>Kelas ABC</th>
            </tr>
        </thead>
        <tbody>
            <?php if (isset($result_data) && $result_data->num_rows > 0): ?>
                <?php while ($brg = $result_data->fetch_assoc()): ?>
                    <?php $stok_total = (int)($brg['toko'] ?? 0) + (int)($brg['gudang'] ?? 0); ?>
                    <tr class="<?php echo ($brg['kelas_abc'] === 'A' ? 'kelas-a-row' : ($brg['kelas_abc'] === 'B' ? 'kelas-b-row' : '')); ?>">
                        <td><?php echo htmlspecialchars($brg['kode']); ?></td>
                        <td><?php echo htmlspecialchars($brg['nama']); ?></td>
                        <td><?php echo htmlspecialchars($brg['kategori'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($brg['supplier'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($brg['satuan'] ?? '-'); ?></td>
                        <td><strong><?php echo $stok_total; ?></strong></td>
                        <td><?php echo number_format($brg['hpp'] ?? 0, 0, ',', '.'); ?></td>
                        <td><strong><?php echo htmlspecialchars($brg['kelas_abc'] ?? 'N/A'); ?></strong></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center;">Tidak ada data barang yang cocok dengan filter.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>