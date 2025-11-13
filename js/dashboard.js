// File: js/dashboard.js
// (VERSI PERBAIKAN FINAL v1.3 - DENGAN FUNGSI RENDER ADMIN LENGKAP)

document.addEventListener('DOMContentLoaded', () => {
    loadDashboardData();
});

async function loadDashboardData() {
    try {
        const response = await fetch('get_dashboard_stats.php');

        if (!response.ok) {
            let errorMsg = `HTTP error! status: ${response.status}`;
            try {
                const errData = await response.json();
                errorMsg = errData.error || errorMsg;
            } catch (e) { /* biarkan errorMsg default */ }
            throw new Error(errorMsg); 
        }

        const result = await response.json();

        if (result.success && result.data) {
            const data = result.data;
            if (data.type === 'admin') {
                renderAdminDashboard(data.admin_data);
            } else if (data.type === 'karyawan') {
                renderKaryawanDashboard(data.karyawan_data);
            }
        } else {
            throw new Error(result.error || 'Data tidak valid dari server');
        }

    } catch (error) {
        console.error('Gagal memuat data dashboard:', error);
        const errorMessageHTML = `<span class="kpi-value-error">${error.message}</span>`;
        const errorTableHTML = (cols) => `<tr><td colspan="${cols}" class="text-center message error">${error.message}</td></tr>`;

        // Error untuk Admin
        setValue('kpi-total-nilai', errorMessageHTML);
        setValue('kpi-item-stock-out', errorMessageHTML);
        setValue('kpi-selisih-opname', errorMessageHTML);
        setValue('kpi-total-sku', errorMessageHTML);
        setValue('table-stock-out', errorTableHTML(3));
        setValue('table-valuable', errorTableHTML(3));
        
        // Error untuk Karyawan
        setValue('kpi-karyawan-total-cek', errorMessageHTML);
        setValue('kpi-karyawan-total-selisih', errorMessageHTML);
        setValue('table-karyawan-sesi', errorTableHTML(5));
    }
}

// ==============================================
// FUNGSI RENDER KARYAWAN (Sudah Benar)
// ==============================================
function renderKaryawanDashboard(data) {
    if (!data) return;
    setValue('kpi-karyawan-total-cek', `${formatAngka(data.kpi.total_cek)} Item`);
    setValue('kpi-karyawan-total-selisih', `${formatAngka(data.kpi.total_selisih)} Item`);
    const tableBody = document.getElementById('table-karyawan-sesi');
    if (tableBody) {
        if (data.riwayat.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="5" class="text-center">Belum ada riwayat sesi opname.</td></tr>';
            return;
        }
        let html = '';
        data.riwayat.forEach(sesi => {
            html += `
                <tr>
                    <td>${sesi.sesi_opname_id}</td>
                    <td>${formatTanggal(sesi.waktu_selesai)}</td>
                    <td>${formatAngka(sesi.total_item_cek)}</td>
                    <td class="${sesi.total_selisih != 0 ? 'text-danger' : ''}">${formatAngka(sesi.total_selisih)}</td>
                    <td><a href="riwayat_opname.php?sesi_id=${sesi.sesi_opname_id}" class="btn btn-sm btn-info"><i class="fas fa-search"></i> Detail</a></td>
                </tr>`;
        });
        tableBody.innerHTML = html;
    }
}

// ==============================================
// FUNGSI RENDER ADMIN (INI PERBAIKANNYA)
// ==============================================
function renderAdminDashboard(data) {
     if (!data) {
         console.warn("renderAdminDashboard dipanggil tanpa data.");
         return;
     }

    // 1. Render KPI Admin
    setValue('kpi-total-nilai', formatRupiah(data.kpi.total_nilai_inventaris));
    setValue('kpi-item-stock-out', formatAngka(data.kpi.item_stock_out));
    setValue('kpi-selisih-opname', formatAngka(data.kpi.selisih_opname));
    setValue('kpi-total-sku', formatAngka(data.kpi.total_sku));

    // 2. Render Tabel Stok Habis
    const tableStockOut = document.getElementById('table-stock-out');
    if (tableStockOut) {
        if (data.tables.top_stock_out_ab && data.tables.top_stock_out_ab.length > 0) {
            let html = '';
            data.tables.top_stock_out_ab.forEach(item => {
                html += `<tr><td>${item.nama}</td><td>${item.kelas_abc}</td><td>${item.supplier_nama}</td></tr>`;
            });
            tableStockOut.innerHTML = html;
        } else {
            tableStockOut.innerHTML = '<tr><td colspan="3" class="text-center">Bagus! Tidak ada stok habis (Kelas A/B).</td></tr>';
        }
    }
    
    // 3. Render Tabel Barang Bernilai
    const tableValuable = document.getElementById('table-valuable');
    if (tableValuable) {
         if (data.tables.top_valuable && data.tables.top_valuable.length > 0) {
            let html = '';
            data.tables.top_valuable.forEach(item => {
                html += `<tr><td>${item.nama}</td><td>${formatAngka(item.stok)}</td><td>${formatRupiah(item.nilai)}</td></tr>`;
            });
            tableValuable.innerHTML = html;
        } else {
            tableValuable.innerHTML = '<tr><td colspan="3" class="text-center">Tidak ada data.</td></tr>';
        }
    }

    // 4. Render Charts (Pastikan Anda sudah memuat Chart.js)
    if (typeof Chart === 'undefined') {
        console.error("Chart.js belum dimuat!");
        return;
    }

    // Chart 1: Nilai ABC
    const ctxValue = document.getElementById('abcValueChart')?.getContext('2d');
    if (ctxValue && data.charts.abc_value) {
        new Chart(ctxValue, {
            type: 'doughnut',
            data: {
                labels: ['Kelas A', 'Kelas B', 'Kelas C', 'Lainnya'],
                datasets: [{
                    data: [
                        data.charts.abc_value.A, data.charts.abc_value.B,
                        data.charts.abc_value.C, data.charts.abc_value.Lainnya
                    ],
                    backgroundColor: ['#d9534f', '#f0ad4e', '#5cb85c', '#cccccc']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
    
    // Chart 2: Jumlah ABC
    const ctxCount = document.getElementById('abcCountChart')?.getContext('2d');
    if (ctxCount && data.charts.abc_count) {
         new Chart(ctxCount, {
            type: 'doughnut',
            data: {
                labels: ['Kelas A', 'Kelas B', 'Kelas C', 'Lainnya'],
                datasets: [{
                    data: [
                        data.charts.abc_count.A, data.charts.abc_count.B,
                        data.charts.abc_count.C, data.charts.abc_count.Lainnya
                    ],
                    backgroundColor: ['#d9534f', '#f0ad4e', '#5cb85c', '#cccccc']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
}

// ==============================================
// FUNGSI HELPER (Universal)
// ==============================================
function setValue(id, value) {
    const el = document.getElementById(id);
    if (el) {
        if (el.tagName === 'SPAN' && el.children.length === 1 && el.children[0].tagName === 'I') {
            el.innerHTML = value;
        } else if (el.tagName === 'TBODY') {
             el.innerHTML = value;
        } else {
            el.innerHTML = value; // Ubah ke innerHTML untuk menangani error message HTML
        }
    }
}
function formatRupiah(angka) {
    angka = parseFloat(angka);
    if (isNaN(angka)) angka = 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR',
        minimumFractionDigits: 0, maximumFractionDigits: 0
    }).format(angka);
}
function formatAngka(angka) {
    angka = parseFloat(angka);
    if (isNaN(angka)) angka = 0;
    return new Intl.NumberFormat('id-ID').format(angka);
}
function formatTanggal(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit'
    }) + ' WIB';
}