<?php
// 1. Sertakan file
require_once 'config.php';
require_once 'src/functions.php'; // Path functions
require_once 'vendor/autoload.php'; // Path vendor

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

require_login(); // Cek login (fungsi ada di src/functions.php)

// 2. Ambil parameter filter
$filter_type = $_GET['filter_type'] ?? 'kategori'; $kategori_terpilih = $_GET['kategori'] ?? ''; $supplier_terpilih = $_GET['supplier'] ?? '';
$biaya_pesan_form = (float)($_GET['biaya_pesan'] ?? 1500000); $lead_time_form = (int)($_GET['lead_time'] ?? 8); $persen_simpan_form = (float)($_GET['persen_simpan'] ?? 20); $interval_hari_form = (int)($_GET['interval_hari'] ?? 365);
$persen_simpan_decimal = $persen_simpan_form / 100;

// 3. Logika ambil data ROP
$peringatan_rop = []; $params = []; $types = ""; $judul_file = "Peringatan_ROP";

if ($filter_type == 'kategori' && !empty($kategori_terpilih)) {
    $sql_base = "SELECT kode, nama, toko, gudang, supplier, satuan FROM barang WHERE CONVERT(kategori USING utf8) = ?"; $params = [$kategori_terpilih]; $types = "s"; $judul_file .= "_Kat_" . preg_replace('/[^A-Za-z0-9_\-]/', '_', $kategori_terpilih);
} elseif ($filter_type == 'supplier' && !empty($supplier_terpilih)) {
    $sql_base = "SELECT kode, nama, toko, gudang, supplier, satuan FROM barang WHERE CONVERT(supplier USING utf8) = ?"; $params = [$supplier_terpilih]; $types = "s"; $judul_file .= "_Sup_" . preg_replace('/[^A-Za-z0-9_\-]/', '_', $supplier_terpilih);
} else { die("Filter invalid."); }

$sql_base .= " ORDER BY nama ASC"; $stmt = $db->prepare($sql_base);
if (!$stmt) die("Prepare failed: " . $db->error);
$stmt->bind_param($types, ...$params); $stmt->execute(); $result_barang = $stmt->get_result();

if ($result_barang->num_rows > 0) {
    while ($barang = $result_barang->fetch_assoc()) {
        $metrics = hitungMetrikInventaris( $barang['kode'], $db, $biaya_pesan_form, $lead_time_form, $persen_simpan_decimal, $interval_hari_form );
        $stok_total = (int)$barang['toko'] + (int)$barang['gudang']; $rop = (int)$metrics['ROP'];
        if ($stok_total <= $rop) {
            $peringatan_rop[] = [ 'nama' => $barang['nama'], 'supplier' => $barang['supplier'], 'stok_total' => $stok_total, 'rop' => $rop, 'eoq' => (int)$metrics['EOQ'], 'satuan' => $barang['satuan'] ?? '' ];
        }
    }
}
$stmt->close();
if (empty($peringatan_rop)) { die("Tidak ada data peringatan ROP untuk diekspor."); }

// 4. Buat Spreadsheet
$spreadsheet = new Spreadsheet(); $sheet = $spreadsheet->getActiveSheet(); $sheet->setTitle('Peringatan ROP');

// 5. Header Excel
$headers = ['Nama Barang', 'Supplier (Kode)', 'Stok Total', 'Reorder Point (ROP)', 'Rekomendasi Pesan (EOQ)', 'Satuan']; $col = 'A';
foreach($headers as $h) { $sheet->setCellValue($col . '1', $h); $col++; }
$lastCol = chr(ord('A') + count($headers) - 1);
$sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray(['font' => ['bold' => true], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

// 6. Data Excel
$row = 2;
foreach ($peringatan_rop as $item) {
    $sheet->setCellValue('A' . $row, $item['nama']); $sheet->setCellValue('B' . $row, $item['supplier']); $sheet->setCellValue('C' . $row, $item['stok_total']);
    $sheet->setCellValue('D' . $row, $item['rop']); $sheet->setCellValue('E' . $row, $item['eoq']); $sheet->setCellValue('F' . $row, $item['satuan']);
    $row++;
}

// 7. Auto-size
foreach (range('A', $lastCol) as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

// 8. Header HTTP
$filename = $judul_file . "_" . date('Ymd_His') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment;filename="' . $filename . '"'); header('Cache-Control: max-age=0'); /* ... headers lainnya ... */ header('Cache-Control: max-age=1'); header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); header('Cache-Control: cache, must-revalidate'); header('Pragma: public');

// 9. Output Excel
$writer = new Xlsx($spreadsheet); $writer->save('php://output');
$db->close(); // Tutup koneksi DB
exit;
?>