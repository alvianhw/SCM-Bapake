<?php
// File: templates/_dashboard_karyawan.php
// (MODIFIKASI LENGKAP)

// Keamanan:
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Akses langsung dilarang.');
}
?>

<div class="dashboard-layout-karyawan">

    <div class="karyawan-main-action">
        <a href="stok_opname.php" class="quick-link-karyawan">
            <i class="fas fa-clipboard-check fa-3x"></i>
            <span>Mulai Stok Opname</span>
            <small>Klik di sini untuk mulai menghitung stok fisik barang.</small>
        </a>
    </div>

    <div class="dash-grid kpi-grid-karyawan">
        <div class="kpi-box">
            <div class="kpi-icon"><i class="fas fa-tasks"></i></div>
            <div class="kpi-content">
                <span class="kpi-title">Item Dihitung Hari Ini</span>
                <span class="kpi-value" id="kpi-karyawan-total-cek"><i class="fas fa-spinner fa-spin"></i></span>
            </div>
        </div>
        <div class="kpi-box kpi-warning">
            <div class="kpi-icon"><i class="fas fa-balance-scale-right"></i></div>
            <div class="kpi-content">
                <span class="kpi-title">Total Selisih Hari Ini</span>
                <span class="kpi-value" id="kpi-karyawan-total-selisih"><i class="fas fa-spinner fa-spin"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="widget-container">
    <h3><i class="fas fa-history"></i> Riwayat 5 Sesi Opname Terakhir Anda</h3>
    <p>Ini adalah 5 sesi terakhir yang Anda lakukan.</p>
    <div class="table-responsive">
        <table class="table-dashboard">
            <thead>
                <tr>
                    <th>ID Sesi</th>
                    <th>Waktu Selesai (Cek Terakhir)</th>
                    <th>Total Item Dicek</th>
                    <th>Total Selisih</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="table-karyawan-sesi">
                <tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat riwayat...</td></tr>
            </tbody>
        </table>
    </div>
</div>