<?php
require_once 'config.php';
require_once 'src/functions.php';

require_login();
$role = $_SESSION['role'] ?? 'karyawan';

// Tentukan template mana yang akan dimuat
$template_file = '';
if ($role == 'admin') {
    $template_file = 'templates/_dashboard_admin.php'; // Asumsi nama file ini
} else {
    $template_file = 'templates/_dashboard_karyawan.php';
}

$page_title = "Dashboard";
include 'templates/_header.php';
?>

<div class="dashboard-wrapper">
    <div class="page-title-wrapper">
        <h1 class="page-title"><?php echo $page_title; ?></h1>
    </div>
    
    <div class="dashboard-content">
        <?php
        // Muat template dashboard yang sesuai
        if (file_exists($template_file)) {
            include $template_file;
        } else {
            echo "<div class='alert alert-danger'>Error: Template dashboard tidak ditemukan.</div>";
        }
        ?>
    </div>
</div>

<?php
// [PENTING] Pindahkan script Chart.js dan dashboard.js ke footer
// Hapus pemanggilan script ini dari <head> jika ada
include 'templates/_footer.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="js/dashboard.js?v=1.4"></script> 

</body>
</html>