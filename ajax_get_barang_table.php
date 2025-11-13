<?php
// File: ajax_get_barang_table.php
// Lokasi: root directory
// (FILE BARU)

require_once 'config.php';
require_once 'src/functions.php'; // Path ke functions
require_login();

$user_role = $_SESSION['role'] ?? 'karyawan';

// --- Ambil Parameter Filter & Paginasi dari URL ---
$filter_kategori = $_GET['kategori'] ?? '';
$filter_sub_kategori = $_GET['sub_kategori'] ?? '';
$filter_supplier = $_GET['supplier'] ?? '';
$filter_search = $_GET['s'] ?? ''; // 's' untuk search

$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$limit = 50; // 50 barang per halaman
$offset = ($page - 1) * $limit;

// --- Bangun Query Berdasarkan Filter ---
// [PENTING] Kita ambil semua kolom (termasuk 'jual' untuk karyawan)
$sql_base = "FROM barang";
$sql_count = "SELECT COUNT(*) ";
$sql_data = "SELECT * "; 

$where_clauses = [];
$params = [];
$types = "";

if (!empty($filter_kategori)) {
    $where_clauses[] = "CONVERT(kategori USING utf8) = ?";
    $params[] = $filter_kategori;
    $types .= "s";
}
if (!empty($filter_sub_kategori)) {
    $where_clauses[] = "CONVERT(golongan USING utf8) = ?";
    $params[] = $filter_sub_kategori;
    $types .= "s";
}
if (!empty($filter_supplier)) {
    $where_clauses[] = "CONVERT(supplier USING utf8) = ?";
    $params[] = $filter_supplier;
    $types .= "s";
}
if (!empty($filter_search)) {
    $where_clauses[] = "(CONVERT(kode USING utf8) LIKE ? OR CONVERT(nama USING utf8) LIKE ?)";
    $search_term = "%" . $filter_search . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

$sql_where = "";
if (!empty($where_clauses)) {
    $sql_where = " WHERE " . implode(" AND ", $where_clauses);
}

// --- Eksekusi Query Count (untuk Paginasi) ---
$stmt_count = $db->prepare($sql_count . $sql_base . $sql_where);
if (!$stmt_count) {
    echo "<div class='message error'>Error (Count): " . $db->error . "</div>";
    exit;
}
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_rows = (int)$stmt_count->get_result()->fetch_row()[0];
$total_pages = ceil($total_rows / $limit);
$stmt_count->close();

// --- Eksekusi Query Data (untuk Tabel) ---
// (Menggunakan perbaikan LIMIT/OFFSET dari sebelumnya)
$sql_limit_offset = " ORDER BY nama ASC LIMIT $limit OFFSET $offset";
$sql_final_data = $sql_data . $sql_base . $sql_where . $sql_limit_offset;

$stmt_data = $db->prepare($sql_final_data);
if (!$stmt_data) {
    echo "<div class='message error'>Error (Data): " . $db->error . "</div>";
    exit;
}
if (!empty($params)) {
    $stmt_data->bind_param($types, ...$params);
}
$stmt_data->execute();
$result_data = $stmt_data->get_result();
$stmt_data->close();
?>

<div class="widget-header-action">
    <h2>Hasil Data</h2>
    <span class="header-info">
        Menampilkan <?php echo $result_data->num_rows; ?> dari total <?php echo $total_rows; ?> barang. Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>.
    </span>
</div>

<div class="table-responsive">
    <?php
    if ($user_role === 'admin') {
        require 'templates/_master_admin.php'; // (file ini tetap sama)
    } else {
        require 'templates/_master_karyawan.php'; // (file ini sudah diubah)
    }
    ?>
</div>

<div class="pagination">
    <?php
    if ($total_pages > 1):
        // Link 'Sebelumnya'
        if ($page > 1):
            $prev_params = http_build_query(array_merge($_GET, ['page' => $page - 1]));
            echo "<a href=\"?$prev_params\" data-page=\"" . ($page - 1) . "\">&laquo; Sebelumnya</a>";
        else:
            echo "<span class=\"disabled\">&laquo; Sebelumnya</span>";
        endif;

        // Link Halaman
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1) echo "<a href=\"?" . http_build_query(array_merge($_GET, ['page' => 1])) . "\" data-page=\"1\">1</a><span class=\"disabled\">...</span>";

        for ($i = $start_page; $i <= $end_page; $i++):
            $page_params = http_build_query(array_merge($_GET, ['page' => $i]));
            if ($i == $page):
                echo "<span class=\"current-page\">$i</span>";
            else:
                echo "<a href=\"?$page_params\" data-page=\"$i\">$i</a>";
            endif;
        endfor;

        if ($end_page < $total_pages) echo "<span class=\"disabled\">...</span><a href=\"?" . http_build_query(array_merge($_GET, ['page' => $total_pages])) . "\" data-page=\"$total_pages\">$total_pages</a>";

        // Link 'Selanjutnya'
        if ($page < $total_pages):
            $next_params = http_build_query(array_merge($_GET, ['page' => $page + 1]));
            echo "<a href=\"?$next_params\" data-page=\"" . ($page + 1) . "\">Selanjutnya &raquo;</a>";
        else:
            echo "<span class=\"disabled\">Selanjutnya &raquo;</span>";
        endif;
    endif;
    ?>
</div>