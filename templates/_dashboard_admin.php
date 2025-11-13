<?php
// File: templates/_dashboard_admin.php
// (MODIFIKASI LENGKAP)

// Keamanan:
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Akses langsung dilarang.');
}

// Tampilkan pesan status cache
$cache_file_path = dirname(__DIR__) . '/dashboard_cache.json';
$cache_time = 'N/A';
if (file_exists($cache_file_path)) {
    $cache_time = date('d M Y, H:i:s', filemtime($cache_file_path));
}
?>

<section class="widget-container" style="margin-bottom: 20px; background-color: var(--light-bg); border: 1px dashed var(--primary-color);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 style="margin: 0;">Kontrol Cache Dashboard</h3>
            <small>Data terakhir diperbarui: <strong><?php echo $cache_time; ?></strong></small>
        </div>
        <a href="generate_dashboard_cache.php" class="btn-filter" 
           onclick="this.innerHTML='<i class=\\'fas fa-spinner fa-spin\\'></i> Sedang Memproses...'; this.classList.add('disabled');">
            <i class="fas fa-sync-alt"></i> Refresh Data Dashboard
        </a>
    </div>
    <?php if(isset($_GET['cache_success'])): ?>
        <div class="message success" style="margin-top: 10px;">Cache dashboard berhasil diperbarui.</div>
    <?php elseif(isset($_GET['cache_error'])): ?>
        <div class="message error" style="margin-top: 10px;">Gagal perbarui cache: <?php echo htmlspecialchars(urldecode($_GET['cache_error'])); ?></div>
    <?php endif; ?>
</section>

<section class="kpi-grid dash-grid">
    <div class="kpi-box">
        <div class="kpi-icon"><i class="fas fa-dollar-sign"></i></div>
        <div class="kpi-content">
            <span class="kpi-title">Total Nilai Inventaris</span>
            <span class="kpi-value" id="kpi-total-nilai"><i class="fas fa-spinner fa-spin"></i></span>
        </div>
    </div>
    <div class="kpi-box kpi-alert">
        <div class="kpi-icon"><i class="fas fa-box-open"></i></div>
        <div class="kpi-content">
            <span class="kpi-title">Item Stok Habis</span>
            <span class="kpi-value" id="kpi-item-stock-out"><i class="fas fa-spinner fa-spin"></i></span>
        </div>
    </div>
    <div class="kpi-box kpi-warning">
        <div class="kpi-icon"><i class="fas fa-balance-scale-right"></i></div>
        <div class="kpi-content">
            <span class="kpi-title">Selisih Opname (Unsolved)</span>
            <span class="kpi-value" id="kpi-selisih-opname"><i class="fas fa-spinner fa-spin"></i></span>
        </div>
    </div>
    <div class="kpi-box">
        <div class="kpi-icon"><i class="fas fa-boxes"></i></div>
        <div class="kpi-content">
            <span class="kpi-title">Total SKU (Master Barang)</span>
            <span class="kpi-value" id="kpi-total-sku"><i class="fas fa-spinner fa-spin"></i></span>
        </div>
    </div>
</section>

<section class="widget-container">
    <h2>Tindakan Cepat (Admin)</h2>
    <div class="quick-links-grid dash-grid">
        <a href="rop_monitor.php" class="quick-link">
            <i class="fas fa-exclamation-triangle"></i>
            <span>Monitor ROP</span>
            <small>Cek barang yang perlu dipesan</small>
        </a>
        <a href="stok_opname.php" class="quick-link">
            <i class="fas fa-clipboard-check"></i>
            <span>Mulai Stok Opname</span>
            <small>Hitung stok fisik barang</small>
        </a>
        <a href="penyesuaian_stok.php" class="quick-link">
            <i class="fas fa-edit"></i>
            <span>Penyesuaian Stok</span>
            <small>Sesuaikan selisih opname</small>
        </a>
        <a href="analisis_abc.php" class="quick-link">
            <i class="fas fa-chart-pie"></i>
            <span>Analisis ABC</span>
            <small>Kelompokkan ulang barang</small>
        </a>
    </div>
</section>

<section class="dash-grid" id="chart-grid">
    <div class="widget-container">
        <h3><i class="fas fa-chart-pie"></i> Komposisi Nilai Inventaris (ABC)</h3>
        <p>Distribusi nilai (Rp) inventaris berdasarkan klasifikasi Pareto.</p>
        <div class="chart-container" style="height: 300px;">
            <canvas id="abcValueChart"></canvas>
        </div>
    </div>
    <div class="widget-container">
        <h3><i class="fas fa-chart-bar"></i> Komposisi Jumlah Item (ABC)</h3>
        <p>Distribusi jumlah (SKU) barang berdasarkan klasifikasi Pareto.</p>
        <div class="chart-container" style="height: 300px;">
            <canvas id="abcCountChart"></canvas>
        </div>
    </div>
</section>

<section class="dash-grid" id="table-grid">
    <div class="widget-container">
        <h3><i class="fas fa-exclamation-circle"></i> Stok Habis Kritis (Kelas A & B)</h3>
        <p>Barang penting (Kelas A/B) yang stoknya 0 dan butuh penanganan.</p>
        <div class="table-responsive">
            <table class="table-dashboard">
                <thead><tr><th>Nama Barang</th><th>Kelas</th><th>Supplier</th></tr></thead>
                <tbody id="table-stock-out">
                    <tr><td colspan="3" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="widget-container">
        <h3><i class="fas fa-gem"></i> 5 Barang Paling Bernilai</h3>
        <p>Barang dengan nilai inventaris (Stok x HPP) tertinggi saat ini.</p>
        <div class="table-responsive">
            <table class="table-dashboard">
                <thead><tr><th>Nama Barang</th><th>Stok</th><th>Nilai (Rp)</th></tr></thead>
                <tbody id="table-valuable">
                    <tr><td colspan="3" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>