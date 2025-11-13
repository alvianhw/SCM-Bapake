<?php
// File: analisis_abc.php
// (VERSI PERBAIKAN - FRONTEND SAJA)

require_once 'templates/_header.php';
require_login();
check_role('admin');

$page_title = "Analisis Klasifikasi ABC";
?>

<div class="widget-container-grid" style="grid-template-columns: 1fr;">
    <section class="widget-container">
        <h2><i class="fas fa-chart-pie"></i> <?php echo $page_title; ?></h2>
        
        <div id="analysis-status">
            </div>

        <form method="POST" action="run_ajax_abc.php" style="margin-top: 25px;" id="abc-form">
            <p>Proses ini akan mengkalkulasi ulang klasifikasi ABC (A=80%, B=15%, C=5%) untuk semua barang berdasarkan nilai inventaris (Stok x HPP). Proses ini mungkin memakan waktu beberapa menit pada data besar.</p>
            <button type="submit" name="run_analysis" class="btn-filter" id="abc-run-btn">
                <i class="fas fa-cogs"></i> Jalankan/Perbarui Analisis ABC
            </button>
        </form>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('abc-form');
    const button = document.getElementById('abc-run-btn');
    const statusContainer = document.getElementById('analysis-status');

    form.addEventListener('submit', async function(e) {
        e.preventDefault(); // Hentikan submit form standar

        // Tampilkan status loading
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses... Ini mungkin butuh waktu lama...';
        button.disabled = true;
        statusContainer.innerHTML = '<div class="message info">Sedang memproses... Harap jangan tutup halaman ini.</div>';

        try {
            const response = await fetch(form.action, {
                method: 'POST'
                // Kita tidak perlu mengirim body, karena file PHP 
                // hanya mengecek fakta bahwa ia di-POST
            });

            const result = await response.json();

            if (!response.ok) {
                // Tangani error dari server (HTTP 500)
                throw new Error(result.error || `Error: ${response.statusText}`);
            }

            // Tampilkan pesan SUKSES
            statusContainer.innerHTML = `
                <div class="message success">
                    ${result.message} ${Number(result.item_count).toLocaleString('id-ID')} barang telah diklasifikasikan ulang.
                    <br>
                    Waktu proses: ${result.waktu_proses} detik.
                </div>
            `;
            button.innerHTML = '<i class="fas fa-check"></i> Selesai!';
            button.disabled = false; // Izinkan run lagi nanti

        } catch (error) {
            // Tampilkan pesan GAGAL
            console.error('Gagal menjalankan analisis:', error);
            statusContainer.innerHTML = `<div class="message error">${error.message}</div>`;
            button.innerHTML = '<i class="fas fa-times"></i> Gagal! Coba Lagi.';
            button.disabled = false;
        }
    });
});
</script>

<?php
require_once 'templates/_footer.php';
?>