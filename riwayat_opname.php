<?php
// [PERBAIKAN] Pindahkan blok ini ke paling atas SEBELUM _header.php
// Pastikan config & functions dimuat DULU
require_once 'config.php';
require_once __DIR__ . '/src/functions.php'; // Use absolute path

// [PERBAIKAN] Ambil Parameter Filter SEKARANG, sebelum _header.php
$filter_tanggal_mulai = $_GET['tgl_mulai'] ?? '';
$filter_tanggal_selesai = $_GET['tgl_selesai'] ?? '';
$filter_username = $_GET['username'] ?? '';
$filter_barang = $_GET['barang'] ?? '';
$filter_sesi = $_GET['sesi'] ?? '';
$filter_lokasi = $_GET['lokasi'] ?? '';
$filter_hanya_selisih = isset($_GET['hanya_selisih']) ? 1 : 0;
$filter_kategori = $_GET['kategori'] ?? '';
$filter_sub_kategori = $_GET['sub_kategori'] ?? '';

// Sekarang panggil _header.php
require_once 'templates/_header.php';
require_login();
check_role('admin'); // Hanya admin

// Ambil data petugas & kategori untuk dropdown filter (setelah $db connect)
$sql_users = "SELECT DISTINCT username FROM users ORDER BY username ASC";
$result_users = $db->query($sql_users);
$sql_kategori_filter = "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND CONVERT(kategori USING utf8) != '' ORDER BY kategori ASC";
$result_kategori_filter = $db->query($sql_kategori_filter);

// Bangun Query Utama
$sql_base = "SELECT lo.id_log, lo.tanggal_cek, lo.username_cek, lo.sesi_opname_id, lo.kode_barang, lo.nama_barang, lo.satuan, lo.lokasi_cek, lo.stok_db, lo.stok_lapangan, lo.selisih
             FROM log_opname lo
             LEFT JOIN barang b ON CONVERT(lo.kode_barang USING utf8) = CONVERT(b.kode USING utf8)";
$where_clauses = []; $params = []; $types = "";

// Tambahkan filter HANYA JIKA ADA NILAI DARI GET
if (!empty($filter_tanggal_mulai)) { $where_clauses[] = "DATE(lo.tanggal_cek) >= ?"; $params[] = $filter_tanggal_mulai; $types .= "s"; }
if (!empty($filter_tanggal_selesai)) { $where_clauses[] = "DATE(lo.tanggal_cek) <= ?"; $params[] = $filter_tanggal_selesai; $types .= "s"; }
if (!empty($filter_username)) { $where_clauses[] = "CONVERT(lo.username_cek USING utf8) = ?"; $params[] = $filter_username; $types .= "s"; }
if (!empty($filter_barang)) { $like_barang = "%" . $filter_barang . "%"; $where_clauses[] = "(CONVERT(lo.kode_barang USING utf8) LIKE ? OR CONVERT(lo.nama_barang USING utf8) LIKE ?)"; $params[] = $like_barang; $params[] = $like_barang; $types .= "ss"; }
if (!empty($filter_sesi)) { $where_clauses[] = "CONVERT(lo.sesi_opname_id USING utf8) = ?"; $params[] = $filter_sesi; $types .= "s"; }
if (!empty($filter_lokasi)) { $where_clauses[] = "CONVERT(lo.lokasi_cek USING utf8) = ?"; $params[] = $filter_lokasi; $types .= "s"; }
if ($filter_hanya_selisih) { $where_clauses[] = "lo.selisih != 0"; }
if (!empty($filter_kategori)) { $where_clauses[] = "CONVERT(b.kategori USING utf8) = ?"; $params[] = $filter_kategori; $types .= "s"; }
if (!empty($filter_sub_kategori)) { $where_clauses[] = "CONVERT(b.golongan USING utf8) = ?"; $params[] = $filter_sub_kategori; $types .= "s"; }

// Gabungkan klausa WHERE
if (!empty($where_clauses)) { $sql_base .= " WHERE " . implode(" AND ", $where_clauses); }
$sql_base .= " ORDER BY lo.tanggal_cek DESC";

// Eksekusi Query
$riwayat_data = []; $error_message = '';
$stmt = $db->prepare($sql_base);
if (!$stmt) { $error_message = "Error prepare query: " . $db->error; }
else {
    if (!empty($params)) {
        if (strlen($types) !== count($params)) {
             $error_message = "Error: Mismatch parameter types (".strlen($types).") and count (".count($params).").";
        } else {
            $stmt->bind_param($types, ...$params);
        }
    }
    if (empty($error_message) && $stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) { $riwayat_data[] = $row; }
    } elseif(empty($error_message)) {
         $error_message = "Error execute query: " . $stmt->error;
    }
    $stmt->close();
}
$export_params = http_build_query($_GET);
$page_title = "Riwayat Stok Opname";
?>

<section class="widget-container parameter-container">
    <h2><i class="fas fa-search"></i> Filter Riwayat Stok Opname</h2>
    <form action="riwayat_opname.php" method="GET" class="parameter-form">
        <div class="parameter-grid">
            <div class="input-group-parameter"><label for="tgl_mulai">Tgl Mulai</label><input type="date" name="tgl_mulai" id="tgl_mulai" value="<?php echo htmlspecialchars($filter_tanggal_mulai); ?>"></div>
            <div class="input-group-parameter"><label for="tgl_selesai">Tgl Selesai</label><input type="date" name="tgl_selesai" id="tgl_selesai" value="<?php echo htmlspecialchars($filter_tanggal_selesai); ?>"></div>
            <div class="input-group-parameter"><label for="filter_username">Petugas</label><select name="username" id="filter_username"><option value="">-- Semua --</option><?php if ($result_users) { mysqli_data_seek($result_users, 0); while ($u = $result_users->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($u['username']); ?>" <?php echo ($filter_username == $u['username']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['username']); ?></option><?php endwhile; } ?></select></div>
            <div class="input-group-parameter"><label for="filter_barang">Barang</label><input type="text" name="barang" id="filter_barang" value="<?php echo htmlspecialchars($filter_barang); ?>" placeholder="Kode/Nama..."></div>
            <div class="input-group-parameter"><label for="sesi">ID Sesi</label><input type="text" name="sesi" id="sesi" value="<?php echo htmlspecialchars($filter_sesi); ?>" placeholder="ID..."></div>
            <div class="input-group-parameter"><label for="filter_lokasi">Lokasi</label><select name="lokasi" id="filter_lokasi"><option value="">-- Semua --</option><option value="toko" <?php echo ($filter_lokasi == 'toko') ? 'selected' : ''; ?>>Toko</option><option value="gudang" <?php echo ($filter_lokasi == 'gudang') ? 'selected' : ''; ?>>Gudang</option></select></div>
            <div class="input-group-parameter"><label for="filter_kategori_riwayat">Kategori</label><select name="kategori" id="filter_kategori_riwayat"><option value="">-- Semua --</option><?php if ($result_kategori_filter) { mysqli_data_seek($result_kategori_filter, 0); while ($k = $result_kategori_filter->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($k['kategori']); ?>" <?php echo ($filter_kategori == $k['kategori']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['kategori']); ?></option><?php endwhile; } ?></select></div>
            <div class="input-group-parameter"><label for="filter_sub_kategori_riwayat">Golongan</label><select name="sub_kategori" id="filter_sub_kategori_riwayat" <?php echo empty($filter_kategori) ? 'disabled' : ''; ?>><option value="">-- Semua --</option><?php /* Opsi JS */ ?></select></div>
            <div class="input-group-parameter" style="justify-content: center; align-items: center; display: flex; gap: 5px;"><input type="checkbox" name="hanya_selisih" id="hanya_selisih" value="1" <?php echo $filter_hanya_selisih ? 'checked' : ''; ?> style="width: auto;"><label for="hanya_selisih">Hanya Selisih</label></div>
        </div>
        <div class="form-actions"><button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button><a href="riwayat_opname.php" class="btn-action cancel">Reset</a></div>
    </form>
</section>

<div class="results-column">
    <div class="action-bar">
        <?php if (!empty($riwayat_data)): ?>
            <button type="button" id="bulk-delete-btn" class="btn-action delete" style="display: none;"><i class="fas fa-trash-alt"></i> Hapus Terpilih</button>
            <a href="export_riwayat_opname.php?<?php echo $export_params; ?>" class="btn-action export" target="_blank"><i class="fas fa-file-excel"></i> Ekspor Hasil</a>
        <?php endif; ?>
    </div>
    <section class="widget-container">
        <h2><i class="fas fa-history"></i> Hasil Riwayat Stok Opname</h2>
         <?php if (!empty($error_message)): ?> <p class="message error"><?php echo "Query Error: " . htmlspecialchars($error_message); ?></p> <?php endif; ?>
        <div class="table-responsive">
            <form id="bulk-delete-form" action="delete_opname_log.php" method="POST">
                <input type="hidden" name="action" value="bulk_delete">
                 <input type="hidden" name="redirect_params" value="<?php echo htmlspecialchars($export_params); ?>">
                <table class="table-dashboard">
                    <thead>
                        <tr>
                            <th style="width: 30px;"><input type="checkbox" id="select-all-logs" title="Pilih Semua"></th>
                            <th>Waktu</th><th>Petugas</th><th>Sesi</th><th>Kode</th><th>Nama</th>
                            <th>Satuan</th><th>Lokasi</th><th>Stok Sis.</th><th>Stok Lap.</th><th>Selisih</th><th>Aksi Ind.</th>
                        </tr>
                    </thead>
                    <tbody>
                         <?php if (empty($riwayat_data) && empty($error_message)): ?>
                            <tr><td colspan="12">Tidak ada data riwayat (sesuai filter).</td></tr>
                        <?php elseif (!empty($riwayat_data)): ?>
                            <?php foreach ($riwayat_data as $log): ?>
                                <tr class="<?php echo ($log['selisih'] != 0) ? 'status-peringatan' : ''; ?>">
                                     <td><input type="checkbox" name="log_ids[]" value="<?php echo $log['id_log']; ?>" class="log-checkbox"></td>
                                     <td><?php echo date('d/m/y H:i', strtotime($log['tanggal_cek'])); ?></td><td><?php echo htmlspecialchars($log['username_cek']); ?></td><td><?php echo htmlspecialchars($log['sesi_opname_id']); ?></td><td><?php echo htmlspecialchars($log['kode_barang']); ?></td><td><?php echo htmlspecialchars($log['nama_barang']); ?></td><td><?php echo htmlspecialchars($log['satuan']); ?></td><td><?php echo htmlspecialchars(ucfirst($log['lokasi_cek'])); ?></td><td><?php echo $log['stok_db']; ?></td><td><?php echo $log['stok_lapangan']; ?></td><td><?php if ($log['selisih'] != 0): ?><strong><?php echo $log['selisih']; ?></strong><?php else: echo $log['selisih']; endif; ?></td>
                                     <td class="actions-cell">
                                         <a href="delete_opname_log.php?id=<?php echo $log['id_log']; ?>&<?php echo $export_params; ?>" class="btn-action delete delete-log-btn" data-id="<?php echo $log['id_log']; ?>"><i class="fas fa-trash"></i></a>
                                     </td>
                                </tr>
                            <?php endforeach; ?>
                         <?php elseif (!empty($error_message)): ?>
                             <tr><td colspan="12" style="color: red; font-style: italic;">Terjadi kesalahan saat memuat data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </form>
        </div>
    </section>
</div>

<?php // JavaScript ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- Load Sub Kategori Filter ---
    const filterKategoriSelectRiwayat = document.getElementById('filter_kategori_riwayat');
    const filterSubKategoriSelectRiwayat = document.getElementById('filter_sub_kategori_riwayat');
    const currentSubKategoriRiwayat = '<?php echo $filter_sub_kategori; ?>';

    if (!filterKategoriSelectRiwayat || !filterSubKategoriSelectRiwayat) {
         console.error("Elemen filter Kategori/Sub Riwayat tidak ditemukan!");
    } else {
        async function loadFilterSubKategoriRiwayat() {
            const selectedKategori = filterKategoriSelectRiwayat.value;
            filterSubKategoriSelectRiwayat.disabled = true;
            filterSubKategoriSelectRiwayat.innerHTML = '<option value="">Memuat...</option>';
            if (!selectedKategori) { filterSubKategoriSelectRiwayat.innerHTML = '<option value="">-- Semua --</option>'; filterSubKategoriSelectRiwayat.disabled = true; return; }
            try {
                const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
                if (!response.ok) { let eT = `Gagal (${response.status})`; try{ const eJ=await response.json(); if(eJ.error) eT+=`: ${eJ.error}`; }catch(e){} throw new Error(eT); }
                const subKategoriList = await response.json(); if (subKategoriList && subKategoriList.error) throw new Error(subKategoriList.error);
                filterSubKategoriSelectRiwayat.innerHTML = '<option value="">-- Semua --</option>';
                if (subKategoriList && Array.isArray(subKategoriList) && subKategoriList.length > 0) {
                     subKategoriList.forEach(sub => { if (sub) { const opt = document.createElement('option'); opt.value = sub; opt.textContent = sub; if (sub === currentSubKategoriRiwayat) opt.selected = true; filterSubKategoriSelectRiwayat.appendChild(opt); }});
                     filterSubKategoriSelectRiwayat.disabled = false;
                } else { filterSubKategoriSelectRiwayat.innerHTML = '<option value="">-- Tidak ada --</option>'; filterSubKategoriSelectRiwayat.disabled = false; }
            } catch (error) { console.error('Error load subkat riwayat:', error); filterSubKategoriSelectRiwayat.innerHTML = `<option value="">Error: ${error.message}</option>`; filterSubKategoriSelectRiwayat.disabled = false; }
        }
        filterKategoriSelectRiwayat.addEventListener('change', loadFilterSubKategoriRiwayat);
        if (filterKategoriSelectRiwayat.value) { loadFilterSubKategoriRiwayat(); }
        else { filterSubKategoriSelectRiwayat.innerHTML = '<option value="">-- Pilih Kategori --</option>'; filterSubKategoriSelectRiwayat.disabled = true; }
    }

    // --- Konfirmasi Hapus Individual ---
    const deleteButtons = document.querySelectorAll('.delete-log-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault(); const logId = this.getAttribute('data-id'); const href = this.getAttribute('href');
            if (confirm(`Yakin hapus data log ID ${logId}?`)) { window.location.href = href; }
        });
    });

    // --- Logika Bulk Delete ---
    const selectAllCheckbox = document.getElementById('select-all-logs');
    const logCheckboxes = document.querySelectorAll('.log-checkbox');
    const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
    const bulkDeleteForm = document.getElementById('bulk-delete-form');

    function toggleBulkDeleteButton() {
        const anyChecked = Array.from(logCheckboxes).some(cb => cb.checked);
        if (bulkDeleteBtn) {
            bulkDeleteBtn.style.display = anyChecked ? 'inline-flex' : 'none';
        }
    }

    if (selectAllCheckbox && logCheckboxes.length > 0 && bulkDeleteBtn && bulkDeleteForm) {
        // Handler untuk checkbox "Pilih Semua"
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            logCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            toggleBulkDeleteButton();
        });

        // Handler untuk setiap checkbox individual
        logCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allChecked = Array.from(logCheckboxes).every(cb => cb.checked);
                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = allChecked;
                }
                toggleBulkDeleteButton();
            });
        });

        // Handler untuk tombol Hapus Terpilih
        bulkDeleteBtn.addEventListener('click', function() {
            const checkedBoxes = document.querySelectorAll('.log-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('Pilih minimal satu data untuk dihapus.');
                return;
            }

            const confirmMessage = checkedBoxes.length === 1 
                ? 'Yakin hapus 1 data log yang dipilih?' 
                : `Yakin hapus ${checkedBoxes.length} data log yang dipilih?`;

            if (confirm(confirmMessage)) {
                bulkDeleteForm.submit();
            }
        });

        toggleBulkDeleteButton();
    } else {
        // console.warn("Elemen bulk delete tidak ada / tidak ada data log."); // Kurangi noise di console
    }
});
</script>

<?php
require_once 'templates/_footer.php';
?>