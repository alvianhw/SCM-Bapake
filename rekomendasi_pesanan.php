<?php
require_once 'templates/_header.php';
require_login();
check_role('admin'); // Rekomendasi pesanan untuk Admin

// Ambil Data Filter Dropdown (Kategori & Supplier)
$sql_kategori = "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND CONVERT(kategori USING utf8) != '' ORDER BY kategori ASC";
$result_kategori = $db->query($sql_kategori);
$sql_suppliers = "SELECT DISTINCT s.kode, s.nama FROM barang AS b JOIN supplier AS s ON b.supplier = s.kode WHERE b.supplier IS NOT NULL AND CONVERT(b.supplier USING utf8) != '' ORDER BY s.nama ASC";
$result_suppliers = $db->query($sql_suppliers);

// Ambil parameter GET untuk nilai default form
$filter_type = $_GET['filter_type'] ?? 'supplier'; // Default ke supplier
$kategori_terpilih = $_GET['kategori'] ?? '';
$sub_kategori_terpilih = $_GET['sub_kategori'] ?? '';
$supplier_terpilih = $_GET['supplier'] ?? '';
// Parameter ROP/EOQ
$biaya_pesan_form = (float)($_GET['biaya_pesan'] ?? 1500000);
$lead_time_form = (int)($_GET['lead_time'] ?? 8);
$persen_simpan_form = (float)($_GET['persen_simpan'] ?? 20);
// Parameter Planner & 'd'
$prediksi_hari_form = (int)($_GET['prediksi_hari'] ?? 30);
$interval_hari_form = (int)($_GET['interval_hari'] ?? 365);

$page_title = "Rekomendasi Pemesanan";
?>

<section class="widget-container parameter-container">
    <h2><i class="fas fa-sliders-h"></i> Parameter Rekomendasi</h2>
    <form action="#" method="GET" class="parameter-form" id="rekomendasi-form">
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
                <label for="sub_kategori">3. Pilih Golongan</label>
                <select name="sub_kategori" id="sub_kategori" disabled>
                    <option value="">-- Pilih Kategori Dulu --</option>
                </select>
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
        <p style="font-weight: 600; font-size: 13px; margin-bottom: 5px; color: var(--text-dark);">Parameter Kalkulasi:</p>
        <div class="parameter-grid four-cols">
             <div class="input-group-parameter"><label for="biaya_pesan">Biaya Pesan (S)</label><input type="number" name="biaya_pesan" id="biaya_pesan" value="<?php echo $biaya_pesan_form; ?>" required></div>
             <div class="input-group-parameter"><label for="lead_time">Lead Time (L)</label><input type="number" name="lead_time" id="lead_time" value="<?php echo $lead_time_form; ?>" required></div>
             <div class="input-group-parameter"><label for="persen_simpan">% Biaya Simpan (H)</label><input type="number" step="0.1" name="persen_simpan" id="persen_simpan" value="<?php echo $persen_simpan_form; ?>" required></div>
             <div class="input-group-parameter"><label for="interval_hari">Analisis Jual (D)</label><input type="number" name="interval_hari" id="interval_hari" value="<?php echo $interval_hari_form; ?>" required></div>
             <div class="input-group-parameter"><label for="prediksi_hari">Target Stok (Hari)</label><input type="number" name="prediksi_hari" id="prediksi_hari" value="<?php echo $prediksi_hari_form; ?>" required></div>
        </div>
        <button type="button" class="btn-filter" id="hitung-rekomendasi-btn"><i class="fas fa-calculator"></i> Cari Rekomendasi</button>
        <div id="loading-status" style="margin-top: 15px; font-weight: bold;"></div>
    </form>
</section>

<div class="results-column" id="rekomendasi-hasil-container">
    <section class="widget-container">
        <h2><i class="fas fa-shopping-cart"></i> Daftar Rekomendasi Pemesanan</h2>
        <p id="rekomendasi-judul-hasil">Pilih filter & klik "Cari Rekomendasi".</p>
        <div id="rekomendasi-hasil-list">
            </div>
    </section>
</div>

<?php // JavaScript ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- Setup Variabel (form, btn, loading, filter, selects) ---
    const form = document.getElementById('rekomendasi-form');
    const hitungBtn = document.getElementById('hitung-rekomendasi-btn');
    const loadingStatus = document.getElementById('loading-status');
    const judulHasil = document.getElementById('rekomendasi-judul-hasil');
    const hasilListContainer = document.getElementById('rekomendasi-hasil-list');
    const filterTypeRadios = document.querySelectorAll('input[name="filter_type"]');
    const kategoriGroupDiv = document.getElementById('filter-group-kategori');
    const kategoriSelect = document.getElementById('kategori');
    const subKategoriGroup = document.getElementById('group_sub_kategori');
    const subKategoriSelect = document.getElementById('sub_kategori');
    const supplierGroup = document.getElementById('group_supplier');
    const supplierSelect = document.getElementById('supplier');

    if (!form || !hitungBtn || !loadingStatus || !judulHasil || !hasilListContainer || !kategoriSelect || !supplierSelect) {
         console.error("Elemen Rekomendasi tidak ditemukan!"); return;
    }

    function showLoading(message) { loadingStatus.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${message}`; hitungBtn.disabled = true; }
    function hideLoading() { loadingStatus.innerHTML = ''; hitungBtn.disabled = false; }

    // --- Fungsi Load Sub Kategori (Copy dari Dashboard) ---
    async function loadSubKategori() {
        const selectedKategori = kategoriSelect.value;
        subKategoriGroup.style.display = 'none'; subKategoriSelect.disabled = true; subKategoriSelect.innerHTML = '<option value="">Memuat...</option>';
        if (!selectedKategori) { subKategoriSelect.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>'; return; }
        try {
            const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
            if (!response.ok) throw new Error('Gagal load');
            const subKategoriList = await response.json(); if (subKategoriList && subKategoriList.error) throw new Error(subKategoriList.error);
            subKategoriSelect.innerHTML = '<option value="">-- Semua Golongan --</option>';
            if (subKategoriList && Array.isArray(subKategoriList) && subKategoriList.length > 0) {
                 subKategoriList.forEach(sub => { if(sub){ const option = document.createElement('option'); option.value = sub; option.textContent = sub; if (sub === '<?php echo $sub_kategori_terpilih; ?>') option.selected = true; subKategoriSelect.appendChild(option); }});
                subKategoriGroup.style.display = 'block'; subKategoriSelect.disabled = false;
            } else { subKategoriSelect.innerHTML = '<option value="">-- Tidak ada --</option>'; subKategoriGroup.style.display = 'block'; }
        } catch (error) { console.error(error); subKategoriSelect.innerHTML = '<option value="">Error</option>'; subKategoriGroup.style.display = 'block'; }
    }

    // --- Fungsi Toggle Filter (Copy dari Dashboard) ---
    function toggleFilterInputs() {
        const selectedType = document.querySelector('input[name="filter_type"]:checked').value;
        if (selectedType === 'kategori') {
            kategoriGroupDiv.style.display = 'block'; kategoriSelect.required = true;
            supplierGroup.style.display = 'none'; supplierSelect.required = false; loadSubKategori();
        } else {
            kategoriGroupDiv.style.display = 'none'; kategoriSelect.required = false;
            subKategoriGroup.style.display = 'none'; subKategoriSelect.value = '';
            supplierGroup.style.display = 'block'; supplierSelect.required = true;
        }
    }
    filterTypeRadios.forEach(radio => radio.addEventListener('change', toggleFilterInputs));
    kategoriSelect.addEventListener('change', loadSubKategori);
    toggleFilterInputs(); // Initial call

    // Fungsi untuk inisialisasi tabel hasil kosong
    function initializeResultTable() {
        hasilListContainer.innerHTML = `
            <div class="table-responsive">
                <table class="table-dashboard" id="rekomendasi-table">
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Stok</th>
                            <th>Pesan (ROP)</th>
                            <th>Pesan (Planner)</th>
                            <th>Final</th>
                            <th>Satuan</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>`;
    }

    // Fungsi untuk menambah atau update baris
    function updateTableRow(item) {
        const table = document.getElementById('rekomendasi-table');
        if (!table) return;

        const tbody = table.querySelector('tbody');
        let row = tbody.querySelector(`tr[data-kode="${item.kode}"]`);
        
        if (!row) {
            row = tbody.insertRow();
            row.setAttribute('data-kode', item.kode);
        }

        row.innerHTML = `
            <td>${item.supplier || 'N/A'}</td>
            <td>${item.kode}</td>
            <td>${item.nama}</td>
            <td><strong>${item.kelas}</strong></td>
            <td>${item.stok}</td>
            <td>${item.pesan_rop > 0 ? item.pesan_rop : '-'}</td>
            <td>${item.pesan_planner > 0 ? item.pesan_planner : '-'}</td>
            <td><strong>${item.rekomendasi_final || '-'}</strong></td>
            <td>${item.satuan}</td>
        `;
    }

    // --- Event listener tombol Hitung Rekomendasi ---
    hitungBtn.addEventListener('click', async () => {
        hasilListContainer.innerHTML = '';
        judulHasil.textContent = 'Memulai...';
        
        const formData = new FormData(form);
        if (formData.get('filter_type') !== 'kategori') { formData.delete('sub_kategori'); }
        const paramsList = new URLSearchParams(formData).toString();
        const paramsCalc = new URLSearchParams({
            biaya_pesan: formData.get('biaya_pesan'),
            lead_time: formData.get('lead_time'),
            persen_simpan: formData.get('persen_simpan'),
            interval_hari: formData.get('interval_hari'),
            prediksi_hari: formData.get('prediksi_hari')
        }).toString();

        showLoading('Mengambil data barang...');
        try {
            const responseList = await fetch(`get_barang_list.php?${paramsList}`);
            if (!responseList.ok) throw new Error(`List Error: ${responseList.statusText}`);
            const barangList = await responseList.json();
            if (barangList.error) throw new Error(barangList.error);
            if (barangList.length === 0) { 
                judulHasil.textContent = `Barang tidak ditemukan.`; 
                hideLoading(); 
                return; 
            }

            judulHasil.textContent = `Menghitung rekomendasi untuk ${barangList.length} barang...`;
            initializeResultTable();
            let rekomendasiItems = []; 
            let barangDihitung = 0;

            for (const barang of barangList) {
                barangDihitung++;
                showLoading(`Hitung ${barangDihitung}/${barangList.length}: ${barang.nama}...`);
                let itemRekomendasi = {
                    kode: barang.kode,
                    nama: barang.nama,
                    kelas: barang.kelas_abc || '-',
                    supplier: 'N/A',
                    stok: 0,
                    satuan: '',
                    pesan_rop: 0,
                    pesan_planner: 0
                };
                let perluPesan = false;

                // 1. Hitung ROP
                const responseCalcROP = await fetch(`calculate_barang.php?mode=rop&kode=${barang.kode}&${paramsCalc}`);
                if (responseCalcROP.ok) {
                    const resultROP = await responseCalcROP.json();
                    if (resultROP.is_alert) {
                        perluPesan = true;
                        itemRekomendasi.pesan_rop = resultROP.eoq || 0;
                        itemRekomendasi.supplier = resultROP.supplier || 'N/A';
                        itemRekomendasi.stok = resultROP.stok_total || 0;
                        itemRekomendasi.satuan = resultROP.satuan || '';
                    }
                } else { console.warn(`Gagal hitung ROP ${barang.kode}`); }

                // 2. Hitung Planner
                const responseCalcPlanner = await fetch(`calculate_barang.php?mode=planner&kode=${barang.kode}&${paramsCalc}`);
                if (responseCalcPlanner.ok) {
                    const resultPlanner = await responseCalcPlanner.json();
                    if (resultPlanner.rekomendasi_pesan > 0) {
                        perluPesan = true;
                        itemRekomendasi.pesan_planner = resultPlanner.rekomendasi_pesan || 0;
                        if (!itemRekomendasi.supplier || itemRekomendasi.supplier === 'N/A') itemRekomendasi.supplier = resultPlanner.supplier || 'N/A';
                        if (itemRekomendasi.stok === 0) itemRekomendasi.stok = resultPlanner.stok_total || 0;
                        if (!itemRekomendasi.satuan) itemRekomendasi.satuan = resultPlanner.satuan || '';
                    }
                } else { console.warn(`Gagal hitung Planner ${barang.kode}`); }

                // 3. Update tabel secara real-time jika perlu pesan
                if (perluPesan) {
                    itemRekomendasi.rekomendasi_final = Math.ceil(Math.max(itemRekomendasi.pesan_rop, itemRekomendasi.pesan_planner));
                    rekomendasiItems.push(itemRekomendasi);
                    // Update tabel secara langsung
                    updateTableRow(itemRekomendasi);
                }
            }

            hideLoading();
            // 4. Update judul dengan hasil akhir
            judulHasil.textContent = rekomendasiItems.length > 0 
                ? `Selesai. Ditemukan ${rekomendasiItems.length} item yang perlu dipesan.` 
                : 'Selesai. Tidak ada item yang perlu dipesan.';

        } catch (error) {
            console.error('Error Hitung Rekomendasi:', error);
            hideLoading(); judulHasil.textContent = 'Gagal.';
            hasilListContainer.innerHTML = `<p class="message error">${error.message}</p>`;
        }
    });

    function renderRekomendasi(items) {
        if (items.length === 0) {
             judulHasil.textContent = 'Tidak ada barang yang perlu dipesan.';
             return;
        }
        judulHasil.textContent = `Ditemukan ${items.length} item perlu dipesan, dikelompokkan per supplier:`;
        
        // Grouping by supplier
        const groupedBySupplier = items.reduce((acc, item) => {
            const supplier = item.supplier || 'Supplier Tidak Diketahui';
            if (!acc[supplier]) { acc[supplier] = []; }
            acc[supplier].push(item);
            return acc;
        }, {});

        let html = '';
        for (const supplier in groupedBySupplier) {
            html += `<h3 style="margin-top: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 5px;">${supplier}</h3>`;
            html += `<div class="table-responsive"><table class="table-dashboard"><thead>
                        <tr><th>Kode</th><th>Nama</th><th>Kelas</th><th>Stok</th><th>Pesan (ROP/EOQ)</th><th>Pesan (Planner)</th><th>Rekomendasi Final</th><th>Satuan</th></tr>
                     </thead><tbody>`;
            groupedBySupplier[supplier].forEach(item => {
                 html += `<tr>
                            <td>${item.kode}</td>
                            <td>${item.nama}</td>
                            <td><strong>${item.kelas}</strong></td>
                            <td>${item.stok}</td>
                            <td>${item.pesan_rop > 0 ? item.pesan_rop : '-'}</td>
                            <td>${item.pesan_planner > 0 ? item.pesan_planner : '-'}</td>
                            <td><strong>${item.rekomendasi_final}</strong></td>
                            <td>${item.satuan}</td>
                         </tr>`;
            });
            html += `</tbody></table></div>`;
        }
        hasilListContainer.innerHTML = html;
    }

});
</script>

<?php
require_once 'templates/_footer.php';
?>