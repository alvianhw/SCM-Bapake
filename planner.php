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
$sub_kategori_terpilih = $_GET['sub_kategori'] ?? ''; // [BARU]
$supplier_terpilih = $_GET['supplier'] ?? '';
$prediksi_hari_form = (int)($_GET['prediksi_hari'] ?? 30);
$interval_hari_form = (int)($_GET['interval_hari'] ?? 365);
?>

<section class="widget-container parameter-container">
    <h2><i class="fas fa-sliders-h"></i> Parameter Perencana Pesanan</h2>
    <form action="#" method="GET" class="parameter-form" id="planner-form">
        <div class="input-group-parameter">
            <label for="prediksi_hari">1. Hitung Kebutuhan (Hari)</label>
            <input type="number" name="prediksi_hari" id="prediksi_hari" value="<?php echo $prediksi_hari_form; ?>" required><small>Contoh: 30</small>
        </div>
        <hr class="parameter-divider">
        <div class="input-group-parameter">
            <label>2. Hitung Berdasarkan:</label>
            <div class="radio-group">
                <input type="radio" id="filter_kategori_planner" name="filter_type" value="kategori" <?php echo ($filter_type == 'kategori') ? 'checked' : ''; ?>><label for="filter_kategori_planner">Kategori</label>
                <input type="radio" id="filter_supplier_planner" name="filter_type" value="supplier" <?php echo ($filter_type == 'supplier') ? 'checked' : ''; ?>><label for="filter_supplier_planner">Supplier</label>
            </div>
        </div>
         <div id="filter-group-kategori-planner"> <div class="input-group-parameter" id="group_kategori_planner">
                <label for="kategori_planner">3. Pilih Kategori</label>
                <select name="kategori" id="kategori_planner">
                    <option value="">-- Pilih Kategori --</option>
                    <?php if ($result_kategori) { mysqli_data_seek($result_kategori, 0); while ($k = $result_kategori->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($k['kategori']); ?>" <?php echo ($kategori_terpilih == $k['kategori']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['kategori']); ?></option>
                    <?php endwhile; } ?>
                </select>
            </div>
            <div class="input-group-parameter" id="group_sub_kategori_planner" style="display: none;">
                 <label for="sub_kategori_planner">4. Pilih Golongan (Opsional)</label>
                 <select name="sub_kategori" id="sub_kategori_planner" disabled>
                     <option value="">-- Pilih Kategori Dulu --</option>
                 </select>
                 <small>Kosongkan untuk semua golongan.</small>
            </div>
        </div>
        <div class="input-group-parameter" id="group_supplier_planner" style="display: none;">
            <label for="supplier_planner">3. Pilih Supplier</label>
            <select name="supplier" id="supplier_planner">
                <option value="">-- Pilih Supplier --</option>
                <?php if ($result_suppliers) { mysqli_data_seek($result_suppliers, 0); while ($s = $result_suppliers->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($s['kode']); ?>" <?php echo ($supplier_terpilih == $s['kode']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nama']); ?></option>
                <?php endwhile; } ?>
            </select>
        </div>
        <hr class="parameter-divider">
        <div class="input-group-parameter">
             <label for="interval_hari" id="label_interval_hari">5. Berdasarkan Data Jual (Hari)</label>
            <input type="number" name="interval_hari" id="interval_hari" value="<?php echo $interval_hari_form; ?>" required><small>Contoh: 365</small>
        </div>
        <button type="button" class="btn-filter" id="hitung-planner-btn"><i class="fas fa-calculator"></i> Hitung Rekap</button>
        <div id="loading-status" style="margin-top: 15px; font-weight: bold;"></div>
    </form>
</section>

<div class="results-column">
    <section class="widget-container">
        <div class="widget-header-action"><h2 id="planner-result-title"><i class="fas fa-calendar-check"></i> Rekap Kebutuhan</h2><a href="#" class="btn-action export" id="export-planner-btn" style="display: none;" target="_blank"><i class="fas fa-file-excel"></i> Ekspor</a></div>
        <p id="planner-judul-hasil">Pilih filter & klik "Hitung Rekap".</p>
        <p id="planner-no-result" class="status-aman" style="display: none;">Tidak ada data barang.</p>
        <div class="table-responsive"><table class="table-dashboard"><thead><tr><th>Nama Barang</th><th>Supplier</th><th>Stok</th><th>Jual Harian (d)</th><th id="th-kebutuhan-target">Target</th><th>Pesan</th><th>Satuan</th></tr></thead><tbody id="planner-table-body"><tr id="planner-initial-message-row"><td colspan="7">Menunggu...</td></tr></tbody></table></div>
    </section>
</div>

<?php // JavaScript AJAX ada di bawah ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const formPlanner = document.getElementById('planner-form');
    const hitungBtnPlanner = document.getElementById('hitung-planner-btn');
    const loadingStatusPlanner = document.getElementById('loading-status');
    const tableBodyPlanner = document.getElementById('planner-table-body');
    const initialMessageRowPlanner = document.getElementById('planner-initial-message-row');
    const noResultMessagePlanner = document.getElementById('planner-no-result');
    const judulHasilPlanner = document.getElementById('planner-judul-hasil');
    const exportBtnPlanner = document.getElementById('export-planner-btn');
    const resultTitlePlanner = document.getElementById('planner-result-title');
    const thKebutuhanTarget = document.getElementById('th-kebutuhan-target');
    // [BARU] Elemen filter Planner
    const filterTypeRadiosPlanner = document.querySelectorAll('input[name="filter_type"]');
    const kategoriGroupDivPlanner = document.getElementById('filter-group-kategori-planner');
    const kategoriSelectPlanner = document.getElementById('kategori_planner');
    const subKategoriGroupPlanner = document.getElementById('group_sub_kategori_planner');
    const subKategoriSelectPlanner = document.getElementById('sub_kategori_planner');
    const supplierGroupPlanner = document.getElementById('group_supplier_planner');
    const supplierSelectPlanner = document.getElementById('supplier_planner');
    const labelIntervalHari = document.getElementById('label_interval_hari');


    if (!formPlanner || !hitungBtnPlanner /* ... etc ... */) { console.error("Elemen Planner tidak ditemukan!"); return; }

    function showLoadingPlanner(message) { loadingStatusPlanner.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${message}`; hitungBtnPlanner.disabled = true; }
    function hideLoadingPlanner() { loadingStatusPlanner.innerHTML = ''; hitungBtnPlanner.disabled = false; }

    // [BARU] Fungsi Load Sub Kategori (Golongan) Planner
    async function loadSubKategoriPlanner() {
        const selectedKategori = kategoriSelectPlanner.value;
        subKategoriGroupPlanner.style.display = 'none'; subKategoriSelectPlanner.disabled = true; subKategoriSelectPlanner.innerHTML = '<option value="">Memuat...</option>';
        if (!selectedKategori) { subKategoriSelectPlanner.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>'; return; }
        try {
            const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
            if (!response.ok) throw new Error('Gagal load golongan');
            const subKategoriList = await response.json();
            subKategoriSelectPlanner.innerHTML = '<option value="">-- Semua Golongan --</option>';
            if (subKategoriList.length > 0) {
                 subKategoriList.forEach(sub => {
                    const option = document.createElement('option'); option.value = sub; option.textContent = sub;
                    if (sub === '<?php echo $sub_kategori_terpilih; ?>') option.selected = true;
                    subKategoriSelectPlanner.appendChild(option);
                });
                subKategoriGroupPlanner.style.display = 'block'; subKategoriSelectPlanner.disabled = false;
            } else { subKategoriSelectPlanner.innerHTML = '<option value="">-- Tidak ada Golongan --</option>'; subKategoriGroupPlanner.style.display = 'block'; }
        } catch (error) { console.error(error); subKategoriSelectPlanner.innerHTML = '<option value="">Error</option>'; subKategoriGroupPlanner.style.display = 'block'; }
    }

     // [BARU] Fungsi Toggle Filter Utama Planner
     function toggleFilterInputsPlanner() {
        const selectedType = document.querySelector('input[name="filter_type"]:checked').value;
        if (selectedType === 'kategori') {
            kategoriGroupDivPlanner.style.display = 'block'; kategoriSelectPlanner.required = true;
            supplierGroupPlanner.style.display = 'none'; supplierSelectPlanner.required = false;
            labelIntervalHari.textContent = '5. Berdasarkan Data Jual (Hari)'; // Update nomor label
            loadSubKategoriPlanner();
        } else { // supplier
            kategoriGroupDivPlanner.style.display = 'none'; kategoriSelectPlanner.required = false; subKategoriGroupPlanner.style.display = 'none'; subKategoriSelectPlanner.value = '';
            supplierGroupPlanner.style.display = 'block'; supplierSelectPlanner.required = true;
            labelIntervalHari.textContent = '4. Berdasarkan Data Jual (Hari)'; // Update nomor label
        }
    }
    // Event listener filter Planner
    filterTypeRadiosPlanner.forEach(radio => radio.addEventListener('change', toggleFilterInputsPlanner));
    kategoriSelectPlanner.addEventListener('change', loadSubKategoriPlanner);
    // Initial call
    toggleFilterInputsPlanner();


    // Event listener tombol Hitung Planner
    hitungBtnPlanner.addEventListener('click', async () => {
        console.log("Tombol Hitung Rekap.");
        tableBodyPlanner.innerHTML = ''; if (initialMessageRowPlanner && initialMessageRowPlanner.parentNode) initialMessageRowPlanner.parentNode.removeChild(initialMessageRowPlanner);
        noResultMessagePlanner.style.display = 'none'; judulHasilPlanner.textContent = 'Memulai...'; exportBtnPlanner.style.display = 'none';
        resultTitlePlanner.innerHTML = `<i class="fas fa-calendar-check"></i> Rekap Kebutuhan`; thKebutuhanTarget.textContent = 'Target';

        const formDataPlanner = new FormData(formPlanner);
         if (formDataPlanner.get('filter_type') !== 'kategori') formDataPlanner.delete('sub_kategori'); // Hapus sub jika filter supplier
        const paramsPlanner = new URLSearchParams(formDataPlanner).toString(); const prediksiHari = formDataPlanner.get('prediksi_hari') || 30;
        console.log("Parameter:", paramsPlanner);

        resultTitlePlanner.innerHTML = `<i class="fas fa-calendar-check"></i> Rekap ${prediksiHari} Hari`; thKebutuhanTarget.textContent = `Target ${prediksiHari} Hari`;

        showLoadingPlanner('Mengambil data...');
        try {
            console.log("Request get_barang_list.php");
            // [MODIFIKASI] Kirim parameter lengkap
            const responseListPlanner = await fetch(`get_barang_list.php?${paramsPlanner}`);
            console.log("Status:", responseListPlanner.status); if (!responseListPlanner.ok) throw new Error(`List Error: ${responseListPlanner.statusText}`);
            const barangListPlanner = await responseListPlanner.json(); console.log("List:", barangListPlanner); if (barangListPlanner.error) throw new Error(barangListPlanner.error);

            if (barangListPlanner.length === 0) { judulHasilPlanner.textContent = `Barang tidak ditemukan.`; noResultMessagePlanner.style.display = 'block'; tableBodyPlanner.innerHTML = `<tr><td colspan="7">Kosong.</td></tr>`; hideLoadingPlanner(); return; }

            const filterTypeDisplayPlanner = formDataPlanner.get('filter_type') === 'kategori' ? 'Kategori' : 'Supplier'; let filterValueDisplayPlanner = ''; let subFilterDisplayPlanner = '';
             if (formDataPlanner.get('filter_type') === 'kategori'){ filterValueDisplayPlanner = formDataPlanner.get('kategori'); if (formDataPlanner.get('sub_kategori')) subFilterDisplayPlanner = ` > ${formDataPlanner.get('sub_kategori')}`; }
             else { const el = formPlanner.querySelector('#supplier_planner option:checked'); filterValueDisplayPlanner = el ? el.text : formDataPlanner.get('supplier'); }
            judulHasilPlanner.textContent = `Rekap ${filterTypeDisplayPlanner}: ${filterValueDisplayPlanner}${subFilterDisplayPlanner}`;

            let barangDihitungPlanner = 0; let adaData = false;
            for (const barang of barangListPlanner) {
                barangDihitungPlanner++; showLoadingPlanner(`Hitung ${barangDihitungPlanner}/${barangListPlanner.length}: ${barang.nama}...`); console.log(`Req hitung ${barang.kode}`);
                 // Parameter calculation tetap sama
                 const calcParamsPlanner = new URLSearchParams({
                     mode: 'planner',
                     kode: barang.kode,
                     prediksi_hari: formDataPlanner.get('prediksi_hari'),
                     interval_hari: formDataPlanner.get('interval_hari')
                }).toString();
                const responseCalcPlanner = await fetch(`calculate_barang.php?${calcParamsPlanner}`);
                console.log(`Status ${barang.kode}:`, responseCalcPlanner.status); if (!responseCalcPlanner.ok) { console.error(`Gagal ${barang.nama}: ${responseCalcPlanner.status}`); tableBodyPlanner.innerHTML += `<tr class="status-error"><td colspan="7">Gagal ${barang.nama}</td></tr>`; continue; }
                const resultPlanner = await responseCalcPlanner.json(); console.log(`Hasil ${barang.kode}:`, resultPlanner); if (resultPlanner.error) { console.error(`Error server ${barang.kode}:`, resultPlanner.error); tableBodyPlanner.innerHTML += `<tr class="status-error"><td colspan="7">Error ${barang.nama}: ${resultPlanner.error}</td></tr>`; continue; }

                adaData = true; const satuanPlanner = resultPlanner.satuan || ''; const rowClass = resultPlanner.rekomendasi_pesan > 0 ? 'status-peringatan' : '';
                const rekomendasiAngka = resultPlanner.rekomendasi_pesan ?? 'N/A'; const rekomendasiText = resultPlanner.rekomendasi_pesan > 0 ? `<strong>${rekomendasiAngka}</strong>` : `${rekomendasiAngka}`;
                const newRowPlanner = `<tr class="${rowClass}"><td>${resultPlanner.nama||'N/A'}</td><td>${resultPlanner.supplier||'N/A'}</td><td><strong>${resultPlanner.stok_total??'N/A'}</strong></td><td>${resultPlanner.permintaan_harian??'N/A'}</td><td>${resultPlanner.kebutuhan_target??'N/A'}</td><td>${rekomendasiText}</td><td>${satuanPlanner}</td></tr>`;
                tableBodyPlanner.innerHTML += newRowPlanner;
            }

            if (!adaData && barangListPlanner.length > 0) { tableBodyPlanner.innerHTML = `<tr><td colspan="7">Tidak ada hasil.</td></tr>`; }
            else if (adaData) { exportBtnPlanner.href = `export_planner.php?${paramsPlanner}`; exportBtnPlanner.style.display = 'inline-flex'; }
            else { noResultMessagePlanner.style.display = 'block'; tableBodyPlanner.innerHTML = `<tr><td colspan="7">Kosong.</td></tr>`; }

            hideLoadingPlanner(); loadingStatusPlanner.innerHTML = `<i class="fas fa-check-circle"></i> Selesai: ${barangListPlanner.length} barang.`;
        } catch (error) { console.error('Error:', error); hideLoadingPlanner(); loadingStatusPlanner.innerHTML = `<i class="fas fa-times-circle"></i> Error: ${error.message}`; judulHasilPlanner.textContent = 'Gagal.'; tableBodyPlanner.innerHTML = `<tr><td colspan="7" style="color: red;">Error: ${error.message}</td></tr>`; }
    });
});
</script>

<?php
require_once 'templates/_footer.php'; // Path footer
?>