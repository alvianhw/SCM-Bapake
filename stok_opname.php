<?php
// Pindahkan blok generate ID ke paling ATAS
require_once 'config.php';
$tanggal_kode = date('dmy'); $tanggal_db = date('Y-m-d'); $prefix_kode = "opname-" . $tanggal_kode;
$nomor_urut_str = '001'; $sesi_opname_id = $prefix_kode . $nomor_urut_str;
if (isset($db) && $db) {
    $sql_urut = "SELECT MAX(CAST(SUBSTRING(sesi_opname_id, LENGTH(?) + 2) AS UNSIGNED)) AS no_urut FROM log_opname WHERE sesi_opname_id LIKE CONCAT(?, '%') AND DATE(tanggal_cek) = ?";
    $stmt_urut = $db->prepare($sql_urut);
    if ($stmt_urut) {
        $prefix_like = $prefix_kode; $stmt_urut->bind_param("sss", $prefix_like, $prefix_like, $tanggal_db);
        if ($stmt_urut->execute()) {
            $res_urut = $stmt_urut->get_result();
            if ($res_urut) { $row_urut = $res_urut->fetch_assoc();
                if ($row_urut && isset($row_urut['no_urut'])) { $last_urut = (int)$row_urut['no_urut']; $new_urut = $last_urut + 1; $nomor_urut_str = str_pad($new_urut, 3, '0', STR_PAD_LEFT); $sesi_opname_id = $prefix_kode . $nomor_urut_str; }
            } else { error_log("Get result failed opname sequence: " . $db->error); }
        } else { error_log("Execute failed opname sequence: " . $stmt_urut->error); }
        $stmt_urut->close();
    } else { error_log("Prepare failed opname sequence: " . $db->error); }
} else { error_log("DB connection not available for generating opname ID."); }

// Sekarang panggil header
require_once 'templates/_header.php';
require_login();

// Ambil Kategori
$sql_kategori = "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND CONVERT(kategori USING utf8) != '' ORDER BY kategori ASC";
$result_kategori = $db->query($sql_kategori);
if (!$result_kategori) { echo "<p class='message error'>Gagal memuat kategori: " . $db->error . "</p>"; }

$page_title = "Stok Opname";
?>

<section class="widget-container parameter-container">
    <h2><i class="fas fa-filter"></i> Filter Area Stok Opname</h2>
    <form action="#" method="GET" class="parameter-form" id="opname-filter-form">
        <input type="hidden" id="sesi_opname_id" value="<?php echo htmlspecialchars($sesi_opname_id ?? 'error_id'); ?>">
        <p style="font-size: 12px; color: var(--text-light); margin-top:-10px; margin-bottom: 15px;">ID Sesi: <strong><?php echo htmlspecialchars($sesi_opname_id ?? 'Error'); ?></strong></p>
        <div class="input-group-parameter">
            <label for="opname_kategori">1. Kategori (Wajib)</label>
            <select name="kategori" id="opname_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php if ($result_kategori) { mysqli_data_seek($result_kategori, 0); while ($k = $result_kategori->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($k['kategori']); ?>"><?php echo htmlspecialchars($k['kategori']); ?></option>
                <?php endwhile; } else { echo "<option value='' disabled>Error load</option>"; } ?>
            </select>
        </div>
        <div class="input-group-parameter">
            <label for="opname_sub_kategori">2. Golongan (Opsional)</label>
            <select name="sub_kategori" id="opname_sub_kategori" disabled>
                <option value="">-- Pilih Kategori Dulu --</option>
            </select>
            <small>Kosongkan untuk semua.</small>
        </div>
        <div class="input-group-parameter">
            <label>3. Lokasi (Wajib)</label>
            <div class="radio-group">
                <input type="radio" id="lokasi_toko" name="lokasi" value="toko" checked><label for="lokasi_toko">Toko</label>
                <input type="radio" id="lokasi_gudang" name="lokasi" value="gudang"><label for="lokasi_gudang">Gudang</label>
            </div>
        </div>
        <button type="button" class="btn-filter" id="mulai-hitung-btn"><i class="fas fa-play"></i> Mulai Hitung</button>
        <div id="opname-loading-status" style="margin-top: 15px; font-weight: bold;"></div>
    </form>
</section>

<div class="results-column">
    <section class="widget-container" id="opname-items-section" style="display: none;">
        <h2 id="opname-items-title"><i class="fas fa-boxes"></i> Daftar Barang</h2>
        <p>Input stok fisik. Klik "Selesai Sesi" jika sudah semua.</p>
        <div id="opname-error-message" class="message error" style="display: none;"></div>
        <div class="table-responsive">
            <table class="table-dashboard">
                <thead>
                    <tr>
                        <th style="width: 60%;">Nama Barang</th>
                        <th>Satuan</th>
                        <th style="width: 150px;">Stok Lapangan</th>
                    </tr>
                </thead>
                <tbody id="opname-items-body"></tbody>
            </table>
        </div>
        <div class="form-actions" style="margin-top: 30px;">
            <button type="button" class="btn-login" id="selesai-opname-btn" disabled><i class="fas fa-check-double"></i> Selesai Sesi</button>
            <span id="opname-selesai-status" style="margin-left: 15px; font-weight: bold;"></span>
        </div>
    </section>
</div>

<?php // JavaScript ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const kategoriSelect = document.getElementById('opname_kategori');
    const subKategoriSelect = document.getElementById('opname_sub_kategori');
    const mulaiHitungBtn = document.getElementById('mulai-hitung-btn');
    const loadingStatus = document.getElementById('opname-loading-status');
    const sesiOpnameIdInput = document.getElementById('sesi_opname_id');
    const itemsSection = document.getElementById('opname-items-section');
    const itemsTitle = document.getElementById('opname-items-title');
    const itemsBody = document.getElementById('opname-items-body');
    const selesaiBtn = document.getElementById('selesai-opname-btn');
    const selesaiStatus = document.getElementById('opname-selesai-status');
    const opnameErrorMessage = document.getElementById('opname-error-message');

    // Pengecekan elemen
    if (!kategoriSelect || !subKategoriSelect || !mulaiHitungBtn || !loadingStatus || !sesiOpnameIdInput || !itemsSection || !itemsTitle || !itemsBody || !selesaiBtn || !selesaiStatus || !opnameErrorMessage) {
        console.error("Elemen penting Stok Opname tidak ditemukan!");
        if(loadingStatus) loadingStatus.innerHTML = '<span style="color:red;">Error: Struktur halaman rusak.</span>';
        return;
    }

    function showLoading(message) { if(loadingStatus) loadingStatus.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${message}`; if(mulaiHitungBtn) mulaiHitungBtn.disabled = true; }
    function hideLoading() { if(loadingStatus) loadingStatus.innerHTML = ''; if(mulaiHitungBtn) mulaiHitungBtn.disabled = false; }

    // Fungsi Load Sub Kategori
    async function loadSubKategoriOpname() {
        const selectedKategori = kategoriSelect.value;
        subKategoriSelect.disabled = true; subKategoriSelect.innerHTML = '<option value="">Memuat...</option>';
        if (!selectedKategori) { subKategoriSelect.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>'; return; }
        try {
            const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
            let errorText = `Gagal load (${response.status} ${response.statusText})`; let resultJson = null;
            try { resultJson = await response.json(); } catch (e) { const rT = await response.text(); console.error("Res non-JSON(subkat):", rT); throw new Error(`Server response invalid (${response.status})`); }
            if (!response.ok) { if(resultJson && resultJson.error) errorText += `: ${resultJson.error}`; console.error('Fetch fail(subkat):', errorText); throw new Error(errorText); }
            if (resultJson && resultJson.error) { console.error('API Error(subkat):', resultJson.error); throw new Error(resultJson.error); }
            if (!Array.isArray(resultJson)) { console.error("Format GOLONGAN salah:", resultJson); throw new Error("Format data golongan salah."); }
            subKategoriSelect.innerHTML = '<option value="">-- Semua Golongan --</option>';
            if (resultJson.length > 0) {
                 resultJson.forEach(sub => { if (sub) { const option = document.createElement('option'); option.value = sub; option.textContent = sub; subKategoriSelect.appendChild(option); } });
                 subKategoriSelect.disabled = false;
            } else { subKategoriSelect.innerHTML = '<option value="">-- Tidak ada Golongan --</option>'; subKategoriSelect.disabled = false; }
        } catch (error) { console.error('Error load subkat:', error); subKategoriSelect.innerHTML = `<option value="">Error: ${error.message}</option>`; subKategoriSelect.disabled = false; }
    }
    kategoriSelect.addEventListener('change', loadSubKategoriOpname);

    // Tombol Mulai Hitung
    mulaiHitungBtn.addEventListener('click', async () => {
        const selectedKategori = kategoriSelect.value; const selectedSubKategori = subKategoriSelect.value; const lokasiRadio = document.querySelector('input[name="lokasi"]:checked'); const selectedLokasi = lokasiRadio ? lokasiRadio.value : null;
        itemsBody.innerHTML = ''; itemsSection.style.display = 'none'; selesaiBtn.disabled = true; selesaiStatus.textContent = ''; opnameErrorMessage.style.display = 'none';
        if (!selectedKategori) { alert('Pilih kategori.'); return; } if (!selectedLokasi) { alert('Pilih lokasi.'); return; }
        showLoading('Mengambil daftar barang...');
        try {
            const params = new URLSearchParams({ action: 'get_items', kategori: selectedKategori, sub_kategori: selectedSubKategori, lokasi: selectedLokasi }).toString();
            const response = await fetch(`get_opname_items.php?${params}`);
            if (!response.ok) throw new Error(`Gagal ambil list (${response.status})`);
            const items = await response.json(); if (items.error) throw new Error(items.error);
            if (!Array.isArray(items)) throw new Error('Format data item salah.');
            if (items.length === 0) { itemsTitle.textContent = 'Barang Tidak Ditemukan'; itemsBody.innerHTML = '<tr><td colspan="3">Tidak ada barang sesuai filter.</td></tr>'; itemsSection.style.display = 'block'; hideLoading(); return; }
            itemsTitle.textContent = `Daftar Barang (${items.length} item)`;
            items.forEach(item => {
                const stokDbAwal = item.stok_db ?? 0; const row = document.createElement('tr');
                row.setAttribute('data-kode', item.kode); row.setAttribute('data-nama', item.nama || 'N/A'); row.setAttribute('data-stok-db-awal', stokDbAwal);
                row.innerHTML = `<td>${item.nama || 'N/A'}</td><td>${item.satuan || ''}</td><td><input type="number" class="stok-lapangan-input" min="0" style="width: 100px;" placeholder="Input fisik..." data-kode="${item.kode}"></td>`;
                itemsBody.appendChild(row);
            });
            itemsSection.style.display = 'block'; selesaiBtn.disabled = false; hideLoading();
        } catch (error) { console.error('Error Mulai Hitung:', error); loadingStatus.innerHTML = `<span style="color:red;">Error: ${error.message}</span>`; itemsSection.style.display = 'none'; }
    });

    // Tombol Selesai Opname
    selesaiBtn.addEventListener('click', async () => {
        const sesiId = sesiOpnameIdInput ? sesiOpnameIdInput.value : null; const lokasiRadioChecked = document.querySelector('input[name="lokasi"]:checked'); const selectedLokasi = lokasiRadioChecked ? lokasiRadioChecked.value : null;
        if (!sesiId || !selectedLokasi) { alert("Error: ID Sesi/Lokasi invalid."); return; }
        selesaiStatus.textContent = 'Memvalidasi...'; opnameErrorMessage.style.display = 'none'; selesaiBtn.disabled = true;
        const itemsData = []; let semuaInputValid = true; const rows = itemsBody.querySelectorAll('tr');

        rows.forEach(row => {
            if (!semuaInputValid) return; // Stop jika sudah ada yg invalid
            const kode = row.getAttribute('data-kode'); const nama = row.getAttribute('data-nama'); const stokDbAwal = row.getAttribute('data-stok-db-awal');
            const inputElement = row.querySelector('.stok-lapangan-input'); const stokLapangan = inputElement ? inputElement.value : '';
            if (stokLapangan === '' || isNaN(parseFloat(stokLapangan)) || parseFloat(stokLapangan) < 0) {
                semuaInputValid = false; if (inputElement) { inputElement.style.borderColor = 'red'; inputElement.focus(); }
            } else {
                 if (inputElement) inputElement.style.borderColor = '';
                 itemsData.push({ kode_barang: kode, nama_barang: nama, lokasi_cek: selectedLokasi, stok_lapangan: parseFloat(stokLapangan), stok_db_awal: parseFloat(stokDbAwal) });
            }
        });

        if (!semuaInputValid) { alert('Isi semua Stok Lapangan dengan angka valid (>= 0).'); selesaiStatus.textContent = ''; selesaiBtn.disabled = false; return; }
        if (rows.length === 0 || itemsData.length === 0) { alert('Tidak ada item.'); selesaiStatus.textContent = ''; selesaiBtn.disabled = false; return; }
        if (!confirm(`Simpan hasil opname ${itemsData.length} item (Sesi ${sesiId})?`)) { selesaiStatus.textContent = ''; selesaiBtn.disabled = false; return; }
        selesaiStatus.textContent = 'Menyimpan...';

        try {
            const response = await fetch('proses_selesai_sesi.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ sesi_opname_id: sesiId, items: itemsData }) });
            let result = {}; let responseText = '';
            try { result = await response.json(); } catch (e) { responseText = await response.text(); console.error("Res non-JSON(selesai):", responseText); throw new Error(`Server response invalid (${response.status})`); }
            if (!response.ok) { let eM=result.error||`Gagal (${response.status})`; if(result.item_kode && result.item_nama){eM=`Gagal: Stok ${result.item_nama}(${result.item_kode}) berubah. Muat ulang.`} else if(result.error){eM=`Gagal: ${result.error}`} throw new Error(eM); }
            if (result.success) {
                selesaiStatus.innerHTML = '<i class="fas fa-check-circle" style="color: green;"></i> Sesi disimpan!';
                alert(`Sesi ${sesiId} disimpan. ${result.items_logged || 0} item tercatat (${result.items_discrepancy || 0} selisih).`);
                window.location.href = `laporan_opname.php?sesi=${sesiId}`;
            } else { throw new Error(result.message || 'Gagal simpan.'); }
        } catch (error) { console.error('Error Selesai Sesi:', error); selesaiStatus.textContent = ''; opnameErrorMessage.textContent = `Error: ${error.message}`; opnameErrorMessage.style.display = 'block'; selesaiBtn.disabled = false; }
    });

});
</script>

<?php
require_once 'templates/_footer.php';
?>