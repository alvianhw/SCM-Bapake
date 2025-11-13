<?php
// Pastikan session dimulai dan role/nama ada
start_session_if_not_started();
$user_role = $_SESSION['role'] ?? 'karyawan';
$nama_display = htmlspecialchars($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'User'));
$role_display = htmlspecialchars(ucfirst($user_role));

// Dapatkan nama file halaman saat ini
$current_page = basename($_SERVER['PHP_SELF']);

// Fungsi helper untuk class active
function is_active($page_name, $current_page) {
    return ($page_name == $current_page) ? 'active' : '';
}
?>
<nav class="main-nav-links" id="main-nav">
    <ul>
        <li><a href="dashboard.php" class="<?php echo is_active('dashboard.php', $current_page); ?>"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="master_barang.php" class="<?php echo is_active('master_barang.php', $current_page); ?>"><i class="fas fa-boxes"></i> Master Barang</a></li>
        <li><a href="planner.php" class="<?php echo is_active('planner.php', $current_page); ?>"><i class="fas fa-calendar-alt"></i> Perencana</a></li>
        <li><a href="rop_monitor.php" class="<?php echo is_active('rop_monitor.php', $current_page); ?>"><i class="fas fa-exclamation-triangle"></i> Monitor ROP</a></li>
        <li><a href="rekomendasi_pesanan.php" class="<?php echo is_active('rekomendasi_pesanan.php', $current_page); ?>"><i class="fas fa-shopping-cart"></i> Rekomendasi</a></li>
        <li><a href="stok_opname.php" class="<?php echo is_active('stok_opname.php', $current_page); ?>"><i class="fas fa-clipboard-check"></i> Stok Opname</a></li>

        <?php if ($user_role === 'admin'): ?>
            <li><a href="riwayat_opname.php" class="<?php echo is_active('riwayat_opname.php', $current_page); ?>"><i class="fas fa-history"></i> Riwayat Opname</a></li>
            <li><a href="penyesuaian_stok.php" class="<?php echo is_active('penyesuaian_stok.php', $current_page); ?>"><i class="fas fa-edit"></i> Penyesuaian Stok</a></li>
            <li><a href="analisis_abc.php" class="<?php echo is_active('analisis_abc.php', $current_page); ?>"><i class="fas fa-chart-pie"></i> Analisis ABC</a></li>
            <li><a href="user_management.php" class="<?php echo in_array($current_page, ['user_management.php', 'user_tambah.php', 'user_edit.php']) ? 'active' : ''; ?>"><i class="fas fa-users-cog"></i> User</a></li>
        <?php endif; ?>

        <?php if (isset($_SESSION['username'])): ?>
            <li class="nav-user-info-dropdown">
                <div class="user-info-display">
                    <span class="user-name"><?php echo $nama_display; ?></span>
                    <span class="user-role"><?php echo $role_display; ?></span>
                </div>
            </li>
        <?php endif; ?>

        <li><a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</nav>