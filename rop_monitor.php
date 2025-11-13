<?php
// Header akan memuat config.php dan functions.php
require_once 'templates/_header.php';
require_login(); // Pastikan login
check_role('admin'); // Rekomendasi pesanan untuk Admin

// Ambil Data Filter Dropdown
$sql_kategori = "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND CONVERT(kategori USING utf8) != '' ORDER BY kategori ASC";
$result_kategori = $db->query($sql_kategori);
$sql_suppliers = "SELECT DISTINCT s.kode, s.nama FROM barang AS b JOIN supplier AS s ON b.supplier = s.kode WHERE b.supplier IS NOT NULL AND CONVERT(b.supplier USING utf8) != '' ORDER BY s.nama ASC";
$result_suppliers = $db->query($sql_suppliers);

// Ambil parameter GET untuk nilai default form
$filter_type = $_GET['filter_type'] ?? 'kategori';
$kategori_terpilih = $_GET['kategori'] ?? '';
$sub_kategori_terpilih = $_GET['sub_kategori'] ?? '';
$supplier_terpilih = $_GET['supplier'] ?? '';
$biaya_pesan_form = (float)($_GET['biaya_pesan'] ?? 1500000);
$lead_time_form = (int)($_GET['lead_time'] ?? 8);
$persen_simpan_form = (float)($_GET['persen_simpan'] ?? 20);
$interval_hari_form = (int)($_GET['interval_hari'] ?? 365);
$page_title = "ROP Monitor";
?>

    <!-- Panel Filter - Kiri -->
    <section class="widget-container parameter-container">
        <h2><i class="fas fa-sliders-h"></i> Parameter Peringatan (EOQ/ROP)</h2>
        <form action="#" method="GET" class="parameter-form" id="rop-form">
            <div class="input-group-parameter">
                <label>1. Hitung Berdasarkan:</label>
                <div class="radio-group">
                    <input type="radio" id="filter_kategori" name="filter_type" value="kategori" <?php echo ($filter_type == 'kategori') ? 'checked' : ''; ?>>
                    <label for="filter_kategori">Kategori</label>
                    <input type="radio" id="filter_supplier" name="filter_type" value="supplier" <?php echo ($filter_type == 'supplier') ? 'checked' : ''; ?>>
                    <label for="filter_supplier">Supplier</label>
                </div>
            </div>
        <div id="filter-group-kategori">
            <div class="input-group-parameter" id="group_kategori">
                <label for="kategori">2. Pilih Kategori</label>
                <select name="kategori" id="kategori">
                    <option value="">-- Pilih Kategori --</option>
                    <?php if ($result_kategori) { mysqli_data_seek($result_kategori, 0); while ($k = $result_kategori->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($k['kategori']); ?>" <?php echo ($kategori_terpilih == $k['kategori']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['kategori']); ?></option>
                    <?php endwhile; } ?>
                </select>
            </div>
            <div class="input-group-parameter" id="group_sub_kategori" style="display: none;">
                 <label for="sub_kategori">3. Pilih Golongan (Opsional)</label>
                 <select name="sub_kategori" id="sub_kategori" disabled>
                     <option value="">-- Pilih Kategori Dulu --</option>
                 </select>
                 <small>Kosongkan untuk semua golongan dalam kategori ini.</small>
            </div>
        </div>
        <div class="input-group-parameter" id="group_supplier" style="display: none;">
            <label for="supplier">2. Pilih Supplier</label>
            <select name="supplier" id="supplier">
                <option value="">-- Pilih Supplier --</option>
                <?php if ($result_suppliers) { mysqli_data_seek($result_suppliers, 0); while ($s = $result_suppliers->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($s['kode']); ?>" <?php echo ($supplier_terpilih == $s['kode']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nama']); ?></option>
                <?php endwhile; } ?>
            </select>
        </div>
        <hr class="parameter-divider">
        <div class="parameter-grid four-cols">
             <div class="input-group-parameter"><label for="biaya_pesan">Biaya Pesan (S)</label><input type="number" name="biaya_pesan" id="biaya_pesan" value="<?php echo $biaya_pesan_form; ?>" required><small>Contoh: 1500000</small></div>
             <div class="input-group-parameter"><label for="lead_time">Lead Time (L)</label><input type="number" name="lead_time" id="lead_time" value="<?php echo $lead_time_form; ?>" required><small>Contoh: 8</small></div>
             <div class="input-group-parameter"><label for="persen_simpan">% Biaya Simpan (H)</label><input type="number" step="0.1" name="persen_simpan" id="persen_simpan" value="<?php echo $persen_simpan_form; ?>" required><small>Contoh: 20</small></div>
             <div class="input-group-parameter"><label for="interval_hari">Analisis Jual (D)</label><input type="number" name="interval_hari" id="interval_hari" value="<?php echo $interval_hari_form; ?>" required><small>Contoh: 365</small></div>
        </div>
        <button type="button" class="btn-filter" id="hitung-rop-btn"><i class="fas fa-calculator"></i> Tampilkan Peringatan</button>
        <div id="loading-status" style="margin-top: 15px; font-weight: bold;"></div>
        </form>
    </section>

    <!-- Panel Konten - Kanan -->
    <div class="results-column">
        <section class="widget-container">
            <div class="widget-header-action">
                <h2><i class="fas fa-exclamation-triangle"></i> PERINGATAN REORDER POINT (ROP)</h2>
                <a href="#" class="btn-action export" id="export-rop-btn" style="display: none;" target="_blank">
                    <i class="fas fa-file-excel"></i> Ekspor
                </a>
            </div>
            <p id="rop-judul-hasil">Pilih filter & klik "Tampilkan Peringatan".</p>
            <p id="rop-no-result" class="status-aman" style="display: none;">Tidak ada barang perlu dipesan.</p>
            <div class="table-responsive">
                <table class="table-dashboard">
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Kelas</th>
                            <th>Supplier</th>
                            <th>Stok</th>
                            <th>ROP</th>
                            <th>Pesan (EOQ)</th>
                            <th>Satuan</th>
                        </tr>
                    </thead>
                    <tbody id="rop-table-body">
                        <tr id="rop-initial-message-row"><td colspan="7">Menunggu...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

<?php // Include external JavaScript file ?>
<script src="js/rop.js"></script>

<?php
require_once 'templates/_footer.php';
?>