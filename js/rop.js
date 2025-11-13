// File: js/rop.js
// (VERSI PERBAIKAN - Bug AJAX diperbaiki)

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('rop-form');
    const hitungBtn = document.getElementById('hitung-rop-btn');
    const loadingStatus = document.getElementById('loading-status');
    const tableBody = document.getElementById('rop-table-body');
    const initialMessageRow = document.getElementById('rop-initial-message-row');
    const noResultMessage = document.getElementById('rop-no-result');
    const judulHasil = document.getElementById('rop-judul-hasil');
    const exportBtn = document.getElementById('export-rop-btn');
    const filterTypeRadios = document.querySelectorAll('input[name="filter_type"]');
    const kategoriGroupDiv = document.getElementById('filter-group-kategori');
    const kategoriSelect = document.getElementById('kategori');
    const subKategoriGroup = document.getElementById('group_sub_kategori');
    const subKategoriSelect = document.getElementById('sub_kategori');
    const supplierGroup = document.getElementById('group_supplier');
    const supplierSelect = document.getElementById('supplier');

    if (!form || !hitungBtn || !loadingStatus || !tableBody || !kategoriSelect) {
        console.error("Elemen ROP tidak ditemukan!");
        return;
    }

    function showLoading(message) {
        loadingStatus.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${message}`;
        hitungBtn.disabled = true;
    }

    function hideLoading() {
        loadingStatus.innerHTML = '';
        hitungBtn.disabled = false;
    }

    async function loadSubKategori() {
        const selectedKategori = kategoriSelect.value;
        subKategoriGroup.style.display = 'none';
        subKategoriSelect.disabled = true;
        subKategoriSelect.innerHTML = '<option value="">Memuat...</option>';
        
        if (!selectedKategori) {
            subKategoriSelect.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>';
            return;
        }

        try {
            const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
            if (!response.ok) throw new Error('Gagal load golongan');
            
            const subKategoriList = await response.json();
            if (subKategoriList.error) throw new Error(subKategoriList.error);
            
            subKategoriSelect.innerHTML = '<option value="">-- Semua Golongan --</option>';
            if (subKategoriList && Array.isArray(subKategoriList) && subKategoriList.length > 0) {
                subKategoriList.forEach(sub => {
                    if(sub) {
                        const option = document.createElement('option');
                        option.value = sub;
                        option.textContent = sub;
                        
                        const urlParams = new URLSearchParams(window.location.search);
                        const sub_kategori_terpilih = urlParams.get('sub_kategori');
                        if (sub === sub_kategori_terpilih) {
                            option.selected = true;
                        }
                        subKategoriSelect.appendChild(option);
                    }
                });
                subKategoriGroup.style.display = 'block';
                subKategoriSelect.disabled = false;
            }
        } catch (error) {
            console.error(error);
            subKategoriSelect.innerHTML = '<option value="">Error</option>';
            subKategoriGroup.style.display = 'block';
        }
    }

    function toggleFilterInputs() {
        const selectedType = document.querySelector('input[name="filter_type"]:checked').value;
        if (selectedType === 'kategori') {
            kategoriGroupDiv.style.display = 'block';
            kategoriSelect.required = true;
            supplierGroup.style.display = 'none';
            supplierSelect.required = false;
            loadSubKategori();
        } else {
            kategoriGroupDiv.style.display = 'none';
            kategoriSelect.required = false;
            subKategoriGroup.style.display = 'none';
            subKategoriSelect.value = '';
            supplierGroup.style.display = 'block';
            supplierSelect.required = true;
        }
    }

    filterTypeRadios.forEach(radio => radio.addEventListener('change', toggleFilterInputs));
    kategoriSelect.addEventListener('change', loadSubKategori);
    toggleFilterInputs();

    // [PERBAIKAN] Ini adalah event handler yang benar
    hitungBtn.addEventListener('click', async () => {
        // Cek validitas form
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        if (initialMessageRow && initialMessageRow.parentNode) {
            tableBody.innerHTML = ''; // Hapus pesan 'Menunggu...'
        }
        noResultMessage.style.display = 'none';
        exportBtn.style.display = 'none';
        judulHasil.textContent = 'Memuat data...';
        
        const formData = new FormData(form);
        if (formData.get('filter_type') !== 'kategori') {
            formData.delete('sub_kategori');
        }
        const params = new URLSearchParams(formData).toString();

        showLoading('Mengambil & menghitung data... Ini mungkin perlu waktu...');
        
        try {
            // [PERBAIKAN] Panggil backend 'get_rop_alert_bulk.php'
            const response = await fetch(`get_rop_alert_bulk.php?${params}`);
            
            if (!response.ok) {
                const errData = await response.json();
                throw new Error(errData.error || `Error: ${response.statusText}`);
            }
            
            const data = await response.json();
            const alerts = data.alerts || [];
            const totalBarang = data.count || 0;
            
            tableBody.innerHTML = ''; // Kosongkan tabel untuk data baru
            
            // Render hasil
            if (alerts.length > 0) {
                judulHasil.textContent = `Menampilkan ${alerts.length} dari ${totalBarang} barang yang stoknya di bawah ROP.`;
                alerts.forEach(item => {
                    const rowClass = item.kelas_abc === 'A' ? 'kelas-a-row' : (item.kelas_abc === 'B' ? 'kelas-b-row' : '');
                    const newRow = `
                        <tr class="${rowClass}">
                            <td>${item.nama || 'N/A'}</td>
                            <td><strong>${item.kelas_abc || 'N/A'}</strong></td>
                            <td>${item.supplier || 'N/A'}</td>
                            <td><strong>${item.stok_total}</strong></td>
                            <td>${item.rop}</td>
                            <td>${item.eoq}</td>
                            <td>${item.satuan || 'N/A'}</td>
                        </tr>`;
                    tableBody.innerHTML += newRow;
                });
                // [PERBAIKAN] Tautkan ke file ekspor yang benar
                exportBtn.href = `export_rop_alert.php?${params}`; 
                exportBtn.style.display = 'inline-flex';
            } else if (totalBarang > 0) {
                judulHasil.textContent = `Stok Aman. ${totalBarang} barang telah diperiksa, tidak ada yang di bawah ROP.`;
                noResultMessage.style.display = 'block';
            } else {
                judulHasil.textContent = 'Tidak ada barang ditemukan untuk filter ini.';
                noResultMessage.style.display = 'block';
            }
            
        } catch (error) {
            console.error('Error fetching ROP data:', error);
            judulHasil.textContent = `Gagal: ${error.message}`;
        } finally {
            hideLoading();
        }
    });
});