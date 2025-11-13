<?php
// Header akan memuat config.php dan functions.php
require_once 'templates/_header.php';
require_login();
check_role('admin'); // Hanya admin

// Ambil Parameter Filter
$filter_tanggal_mulai = $_GET['tgl_mulai'] ?? ''; $filter_tanggal_selesai = $_GET['tgl_selesai'] ?? ''; $filter_username = $_GET['username'] ?? ''; $filter_barang = $_GET['barang'] ?? ''; $filter_sesi = $_GET['sesi'] ?? ''; $filter_lokasi = $_GET['lokasi'] ?? '';
$filter_kategori = $_GET['kategori'] ?? ''; $filter_sub_kategori = $_GET['sub_kategori'] ?? '';

// Ambil data petugas & kategori untuk dropdown filter
$sql_users = "SELECT DISTINCT username FROM users ORDER BY username ASC"; $result_users = $db->query($sql_users);
$sql_kategori_filter = "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND CONVERT(kategori USING utf8) != '' ORDER BY kategori ASC"; $result_kategori_filter = $db->query($sql_kategori_filter);

// Bangun Query Utama - Ambil log opname yang berselisih DAN BELUM disesuaikan
$sql_base = "SELECT 
    lo.id_log, 
    lo.tanggal_cek, 
    lo.username_cek, 
    lo.sesi_opname_id, 
    lo.kode_barang, 
    lo.nama_barang, 
    lo.satuan, 
    lo.lokasi_cek, 
    lo.stok_db AS stok_sistem_opname, 
    lo.stok_lapangan, 
    lo.selisih,
    CASE 
        WHEN lo.lokasi_cek = 'toko' THEN b.toko 
        WHEN lo.lokasi_cek = 'gudang' THEN b.gudang 
        ELSE NULL 
    END AS stok_sistem_saat_ini,
    b.kategori, 
    b.golongan
FROM log_opname lo
LEFT JOIN barang b ON CONVERT(lo.kode_barang USING utf8) = CONVERT(b.kode USING utf8)
WHERE lo.selisih != 0 
AND lo.id_log NOT IN (
    SELECT id_log_opname_ref 
    FROM log_penyesuaian_stok 
    WHERE id_log_opname_ref IS NOT NULL
)";
$where_clauses = []; $params = []; $types = "";

// Tambahkan filter HANYA JIKA ADA NILAI DARI GET
if (!empty($filter_tanggal_mulai)) { $where_clauses[] = "DATE(lo.tanggal_cek) >= ?"; $params[] = $filter_tanggal_mulai; $types .= "s"; }
if (!empty($filter_tanggal_selesai)) { $where_clauses[] = "DATE(lo.tanggal_cek) <= ?"; $params[] = $filter_tanggal_selesai; $types .= "s"; }
if (!empty($filter_username)) { $where_clauses[] = "CONVERT(lo.username_cek USING utf8) = ?"; $params[] = $filter_username; $types .= "s"; }
if (!empty($filter_barang)) { $like_barang = "%" . $filter_barang . "%"; $where_clauses[] = "(CONVERT(lo.kode_barang USING utf8) LIKE ? OR CONVERT(lo.nama_barang USING utf8) LIKE ?)"; $params[] = $like_barang; $params[] = $like_barang; $types .= "ss"; }
if (!empty($filter_sesi)) { $where_clauses[] = "CONVERT(lo.sesi_opname_id USING utf8) = ?"; $params[] = $filter_sesi; $types .= "s"; }
if (!empty($filter_lokasi)) { $where_clauses[] = "CONVERT(lo.lokasi_cek USING utf8) = ?"; $params[] = $filter_lokasi; $types .= "s"; }
if (!empty($filter_kategori)) { $where_clauses[] = "CONVERT(b.kategori USING utf8) = ?"; $params[] = $filter_kategori; $types .= "s"; }
if (!empty($filter_sub_kategori)) { $where_clauses[] = "CONVERT(b.golongan USING utf8) = ?"; $params[] = $filter_sub_kategori; $types .= "s"; }

// Gabungkan klausa WHERE
if (!empty($where_clauses)) { $sql_base .= " AND " . implode(" AND ", $where_clauses); }
$sql_base .= " ORDER BY lo.tanggal_cek DESC, lo.nama_barang ASC";

// Eksekusi Query
$selisih_data = []; $error_message = '';
$stmt = $db->prepare($sql_base);
if (!$stmt) { $error_message = "Error prepare query: " . $db->error; }
else {
    if (!empty($params)) { if (strlen($types) !== count($params)) { $error_message = "Param mismatch"; } else { $stmt->bind_param($types, ...$params); } }
    if (empty($error_message) && $stmt->execute()) { $result = $stmt->get_result(); while ($row = $result->fetch_assoc()) { $selisih_data[] = $row; } } elseif(empty($error_message)) { $error_message = "Error execute query: " . $stmt->error; }
    $stmt->close();
}

$page_title = "Penyesuaian Stok Opname";
?>

<section class="widget-container parameter-container">
    <h2><i class="fas fa-filter"></i> Filter Daftar Tunggu</h2>
    <form action="penyesuaian_stok.php" method="GET" class="parameter-form">
        <div class="parameter-grid">
            <div class="input-group-parameter"><label for="tgl_mulai">Tgl Opname Mulai</label><input type="date" name="tgl_mulai" id="tgl_mulai" value="<?php echo htmlspecialchars($filter_tanggal_mulai); ?>"></div>
            <div class="input-group-parameter"><label for="tgl_selesai">Tgl Opname Selesai</label><input type="date" name="tgl_selesai" id="tgl_selesai" value="<?php echo htmlspecialchars($filter_tanggal_selesai); ?>"></div>
            <div class="input-group-parameter"><label for="username">Petugas</label><select name="username" id="username"><option value="">-- Semua --</option><?php if ($result_users) { mysqli_data_seek($result_users, 0); while ($u = $result_users->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($u['username']); ?>" <?php echo ($filter_username == $u['username']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['username']); ?></option><?php endwhile; } ?></select></div>
            <div class="input-group-parameter"><label for="barang">Barang</label><input type="text" name="barang" id="barang" value="<?php echo htmlspecialchars($filter_barang); ?>" placeholder="Kode/Nama..."></div>
            <div class="input-group-parameter"><label for="sesi">ID Sesi</label><input type="text" name="sesi" id="sesi" value="<?php echo htmlspecialchars($filter_sesi); ?>" placeholder="ID..."></div>
            <div class="input-group-parameter"><label for="lokasi">Lokasi</label><select name="lokasi" id="lokasi"><option value="">-- Semua --</option><option value="toko" <?php echo ($filter_lokasi == 'toko') ? 'selected' : ''; ?>>Toko</option><option value="gudang" <?php echo ($filter_lokasi == 'gudang') ? 'selected' : ''; ?>>Gudang</option></select></div>
            <div class="input-group-parameter"><label for="filter_kategori">Kategori</label><select name="kategori" id="filter_kategori"><option value="">-- Semua --</option><?php if ($result_kategori_filter) { mysqli_data_seek($result_kategori_filter, 0); while ($k = $result_kategori_filter->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($k['kategori']); ?>" <?php echo ($filter_kategori == $k['kategori']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['kategori']); ?></option><?php endwhile; } ?></select></div>
            <div class="input-group-parameter"><label for="filter_sub_kategori">Golongan</label><select name="sub_kategori" id="filter_sub_kategori" <?php echo empty($filter_kategori) ? 'disabled' : ''; ?>><option value="">-- Semua --</option><?php /* Opsi JS */ ?></select></div>
        </div>
        <div class="form-actions"><button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Terapkan Filter</button><a href="penyesuaian_stok.php" class="btn-action cancel">Reset Filter</a></div>
    </form>
</section>

<div class="results-column">
    <section class="widget-container results-section">
        <h2><i class="fas fa-edit"></i> Daftar Tunggu Penyesuaian Stok</h2>
        <?php if (!empty($error_message)): ?> <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
        <?php elseif (empty($selisih_data)): ?> <p class="status-aman">Tidak ada data selisih yang perlu disesuaikan (sesuai filter).</p>
        <?php else: ?>
            <p>Total item perlu penyesuaian: <?php echo count($selisih_data); ?>. Klik "Sesuaikan" untuk update stok.</p>
            <div class="table-responsive"><table class="table-dashboard">
                <thead><tr><th>Tgl Cek</th><th>Petugas</th><th>Sesi</th><th>Kode</th><th>Nama</th><th>Satuan</th><th>Lokasi</th><th>Stok (Opn)</th><th>Stok Lap.</th><th>Selisih</th><th>Stok Kini</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($selisih_data as $item): ?>
                        <tr class="status-peringatan">
                            <td><?php echo date('d/m/y H:i', strtotime($item['tanggal_cek'])); ?></td><td><?php echo htmlspecialchars($item['username_cek']); ?></td><td><?php echo htmlspecialchars($item['sesi_opname_id']); ?></td><td><?php echo htmlspecialchars($item['kode_barang']); ?></td><td><?php echo htmlspecialchars($item['nama_barang']); ?></td><td><?php echo htmlspecialchars($item['satuan']); ?></td><td><?php echo htmlspecialchars(ucfirst($item['lokasi_cek'])); ?></td><td><?php echo $item['stok_sistem_opname']; ?></td><td><?php echo $item['stok_lapangan']; ?></td><td><strong><?php echo $item['selisih']; ?></strong></td><td><?php echo $item['stok_sistem_saat_ini'] ?? '<i style="color:grey">N/A</i>'; ?></td>
                            <td class="actions-cell">
                                 <?php if ($item['stok_sistem_saat_ini'] !== null): ?>
                                    <form action="proses_penyesuaian.php" method="POST" style="display: inline;" onsubmit="return confirm('Sesuaikan stok <?php echo htmlspecialchars(addslashes($item['nama_barang'])); ?> di <?php echo ucfirst($item['lokasi_cek']); ?> jadi <?php echo $item['stok_lapangan']; ?>?\nStok kini: <?php echo $item['stok_sistem_saat_ini']; ?>')">
                                        <input type="hidden" name="id_log" value="<?php echo $item['id_log']; ?>">
                                        <input type="hidden" name="current_url_params" value="<?php echo http_build_query($_GET); ?>">
                                        <button type="submit" class="btn-action edit"><i class="fas fa-check"></i> Sesuaikan</button>
                                    </form>
                                <?php else: ?> <span style="color: red; font-size: 11px;">Stok kini N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>

<?php // JavaScript untuk load sub-kategori filter ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- Load Sub Kategori Filter ---
    const filterKategoriSelect = document.getElementById('filter_kategori');
    const filterSubKategoriSelect = document.getElementById('filter_sub_kategori');
    const currentSubKategori = '<?php echo $filter_sub_kategori; ?>';

    if (!filterKategoriSelect || !filterSubKategoriSelect) {
        console.error("Elemen filter Kategori/Sub Penyesuaian tidak ditemukan!");
    } else {
        async function loadFilterSubKategori() {
            const selectedKategori = filterKategoriSelect.value;
            filterSubKategoriSelect.disabled = true;
            filterSubKategoriSelect.innerHTML = '<option value="">Memuat...</option>';
            if (!selectedKategori) { filterSubKategoriSelect.innerHTML = '<option value="">-- Semua --</option>'; filterSubKategoriSelect.disabled = true; return; }
            try {
                const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
                if (!response.ok) { let eT=`Gagal (${response.status})`; try{const eJ=await response.json(); if(eJ.error) eT+=`: ${eJ.error}`; }catch(e){} throw new Error(eT); }
                const subKategoriList = await response.json(); if (subKategoriList && subKategoriList.error) throw new Error(subKategoriList.error);
                filterSubKategoriSelect.innerHTML = '<option value="">-- Semua --</option>';
                if (subKategoriList && Array.isArray(subKategoriList) && subKategoriList.length > 0) {
                     subKategoriList.forEach(sub => { if(sub){ const opt = document.createElement('option'); opt.value = sub; opt.textContent = sub; if (sub === currentSubKategori) opt.selected = true; filterSubKategoriSelect.appendChild(opt); }});
                     filterSubKategoriSelect.disabled = false;
                } else { filterSubKategoriSelect.innerHTML = '<option value="">-- Tidak ada --</option>'; filterSubKategoriSelect.disabled = false; }
            } catch (error) { console.error('Error load subkat penyesuaian:', error); filterSubKategoriSelect.innerHTML = `<option value="">Error: ${error.message}</option>`; filterSubKategoriSelect.disabled = false; }
        }
        filterKategoriSelect.addEventListener('change', loadFilterSubKategori);
        if (filterKategoriSelect.value) { loadFilterSubKategori(); }
        else { filterSubKategoriSelect.innerHTML = '<option value="">-- Pilih Kategori --</option>'; filterSubKategoriSelect.disabled = true; }
    }
});
</script>


<?php
require_once 'templates/_footer.php';
?>