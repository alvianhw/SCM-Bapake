<?php
// File: master_barang.php
// (VERSI PERBAIKAN)

require_once 'templates/_header.php'; // Memuat config.php dan functions.php
require_login();

$page_title = "Master Data Barang";

// --- Ambil Data untuk Filter Dropdown ---
$sql_kategori = "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND CONVERT(kategori USING utf8) != '' ORDER BY kategori ASC";
$result_kategori = $db->query($sql_kategori);
// Query ini ada, tapi elemen HTML-nya tidak ada di form. Ini adalah sumber bug JS.
$sql_suppliers = "SELECT DISTINCT s.kode, s.nama FROM barang AS b JOIN supplier AS s ON b.supplier = s.kode WHERE b.supplier IS NOT NULL AND CONVERT(b.supplier USING utf8) != '' ORDER BY s.nama ASC";
$result_suppliers = $db->query($sql_suppliers);

// --- Ambil Parameter Filter Awal (untuk state form) ---
$filter_kategori = $_GET['kategori'] ?? '';
$filter_sub_kategori = $_GET['sub_kategori'] ?? ''; 
$filter_supplier = $_GET['supplier'] ?? '';
$filter_search = $_GET['s'] ?? '';
?>
<div class="master-wrapper">
    <div class="page-title-wrapper">
        <h1 class="page-title"><?php echo $page_title; ?></h1>
    </div>
    
    <div class="master-content">
        <form method="GET" action="master_barang.php" id="filter-master-form">
            <div class="master-filters widget-container">
                <h2><i class="fas fa-filter"></i> Filter Barang</h2>
        
        <div class="parameter-grid" id="master-barang-filter-grid"> 
            <div class="input-group-parameter">
                <label for="kategori"><i class="fas fa-tags"></i> Kategori</label>
                <select id="kategori" name="kategori">
                    <option value="">-- Semua Kategori --</option>
                    <?php if ($result_kategori->num_rows > 0): ?>
                        <?php while($row = $result_kategori->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($row['kategori']); ?>" <?php echo ($filter_kategori == $row['kategori']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($row['kategori']); ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>
            
            <div class="input-group-parameter" id="group_sub_kategori">
                <label for="sub_kategori"><i class="fas fa-tag"></i> Golongan</label>
                <select id="sub_kategori" name="sub_kategori" disabled>
                    <option value="">-- Pilih Kategori Dulu --</option>
                </select>
            </div>

            <div class="input-group-parameter">
                <label for="search_query"><i class="fas fa-search"></i> Cari (Kode/Nama)</label>
                <input type="text" id="search_query" name="s" placeholder="Ketik untuk mencari..." value="<?php echo htmlspecialchars($filter_search); ?>">
            </div>
        </div>
        
        <div class="form-actions" style="border-top: 1px solid var(--border-color); margin-top: 15px; padding-top: 15px;">
           <a href="master_barang.php" class="btn-filter"><i class="fas fa-undo"></i> Reset Semua Filter</a>
        </div>
    </section>

            <div class="master-table-wrapper">
                <div id="barang-results-container" class="master-table-scroll">
                    <div class="master-table-content" style="padding: 40px; text-align: center;">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p>Memuat data barang...</p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- Ambil Elemen ---
    const form = document.getElementById('filter-master-form');
    const kategoriSelect = document.getElementById('kategori');
    const subKategoriSelect = document.getElementById('sub_kategori');
    // 'supplierSelect' akan 'null' karena id="supplier" tidak ada di HTML
    const supplierSelect = document.getElementById('supplier'); 
    const searchInput = document.getElementById('search_query');
    const resultsContainer = document.getElementById('barang-results-container');
    
    let debounceTimer; // Timer untuk live search
    
    let currentSubKategori = "<?php echo htmlspecialchars($filter_sub_kategori, ENT_QUOTES); ?>";

    // --- Fungsi Debounce (Menunggu user selesai mengetik) ---
    function debounce(func, delay) {
        return function() {
            const context = this;
            const args = arguments;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => func.apply(context, args), delay);
        }
    }

    // --- Fungsi Utama: Fetch Data via AJAX ---
    async function fetchBarangResults(page = 1) {
        // Tampilkan loading
        resultsContainer.innerHTML = `<div style="padding: 40px; text-align: center;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Memuat...</p></div>`;

        // Ambil semua data form + halaman
        const formData = new FormData(form);
        formData.set('page', page); // Set halaman
        
        const params = new URLSearchParams(formData).toString();
        const url = `ajax_get_barang_table.php?${params}`;

        try {
            const response = await fetch(url);
            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`HTTP ${response.status}: ${errorText}`);
            }
            const html = await response.text();
            
            // Masukkan HTML baru ke container
            resultsContainer.innerHTML = html;
            
            // Update URL di browser tanpa reload
            history.pushState(null, '', `master_barang.php?${params}`);
            
        } catch (error) {
            console.error('Fetch error:', error);
            resultsContainer.innerHTML = `<div class="message error"><b>Gagal memuat data:</b><br><small>${error.message}</small></div>`;
        }
    }

    // --- Fungsi Load Sub-Kategori ---
    async function loadSubKategori() {
        // [PERBAIKAN] Cek jika kategoriSelect ada sebelum ambil .value
        const selectedKategori = kategoriSelect ? kategoriSelect.value : '';
        
        if (!selectedKategori) {
            if (subKategoriSelect) {
                subKategoriSelect.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>';
                subKategoriSelect.disabled = true;
            }
            return;
        }
        
        if (subKategoriSelect) {
            subKategoriSelect.innerHTML = '<option value="">Memuat...</option>';
            subKategoriSelect.disabled = true;
        }
        
        try {
            const response = await fetch(`get_opname_items.php?action=get_subkategori&kategori=${encodeURIComponent(selectedKategori)}`);
            if (!response.ok) throw new Error('Gagal load golongan');
            const subKategoriList = await response.json();
            
            if (subKategoriSelect) {
                subKategoriSelect.innerHTML = '<option value="">-- Semua Golongan --</option>';
                if (subKategoriList && Array.isArray(subKategoriList) && subKategoriList.length > 0) {
                    subKategoriList.forEach(sub => {
                        if(sub) {
                            const option = document.createElement('option');
                            option.value = sub;
                            option.textContent = sub;
                            if (sub === currentSubKategori) {
                                option.selected = true;
                            }
                            subKategoriSelect.appendChild(option);
                        }
                    });
                }
                subKategoriSelect.disabled = false;
            }
        } catch (error) { 
            console.error("Gagal load subkategori:", error);
            if (subKategoriSelect) {
                subKategoriSelect.innerHTML = '<option value="">Error load</option>';
                subKategoriSelect.disabled = false;
            }
        }
    }

    // --- Pasang Event Listeners ---

    // 1. Filter dropdowns (Kategori, Sub, Supplier)
    
    // [PERBAIKAN DIMULAI] 
    // Kita hapus 'supplierSelect' dari array ini karena dia 'null'.
    // Kita juga tambahkan 'if (select)' di dalamnya agar lebih aman.
    [kategoriSelect, subKategoriSelect].forEach(select => {
        // Cek jika elemennya (select) benar-benar ada (tidak null)
        if (select) { 
            select.addEventListener('change', () => {
                if (select.id === 'kategori') {
                    currentSubKategori = ''; // Reset sub-kat saat kat berubah
                    loadSubKategori();
                }
                fetchBarangResults(1); // Ambil halaman 1
            });
        }
    });
    // [PERBAIKAN SELESAI]

    // 2. Live search (debounced)
    // [PERBAIKAN] Tambahkan cek 'if' di sini juga
    if (searchInput) {
        searchInput.addEventListener('keyup', debounce(() => {
            fetchBarangResults(1); // Ambil halaman 1
        }, 500)); // Tunggu 500ms setelah user berhenti mengetik
    }

    // 3. Paginasi (via event delegation)
    if (resultsContainer) {
        resultsContainer.addEventListener('click', function(e) {
            if (e.target.matches('.pagination a')) {
                e.preventDefault(); // Hentikan link
                const page = e.target.dataset.page;
                if (page) {
                    fetchBarangResults(page);
                    window.scrollTo(0, 0); // Scroll ke atas
                }
            }
        });
    }
    
    // 4. Hentikan form submit standar
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Selalu gunakan AJAX
            fetchBarangResults(1);
        });
    }

    // --- Inisialisasi ---
    loadSubKategori(); // Muat sub-kategori jika Kategori sudah terpilih
    fetchBarangResults(1); // Muat data awal (halaman 1)
});
</script>

<?php
require_once 'templates/_footer.php';
?>