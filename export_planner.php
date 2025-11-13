<?php
// 1. Sertakan file
require_once 'config.php';
require_once 'src/functions.php'; // Path functions
require_once 'vendor/autoload.php'; // Path vendor

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

require_login(); // Cek login

// 2. Ambil parameter filter
$filter_type = $_GET['filter_type'] ?? 'kategori'; $kategori_terpilih = $_GET['kategori'] ?? ''; $supplier_terpilih = $_GET['supplier'] ?? '';
$prediksi_hari_form = (int)($_GET['prediksi_hari'] ?? 30); $interval_hari_form = (int)($_GET['interval_hari'] ?? 365);

// 3. Logika ambil data rekap
$rekap_data = []; $params = []; $types = ""; $judul_file = "Rekap_Kebutuhan_" . $prediksi_hari_form . "Hari";

if ($filter_type == 'kategori' && !empty($kategori_terpilih)) {
    $sql_base = "SELECT kode, nama, supplier, satuan FROM barang WHERE CONVERT(kategori USING utf8) = ?"; $params = [$kategori_terpilih]; $types = "s"; $judul_file .= "_Kat_" . preg_replace('/[^A-Za-z0-9_\-]/', '_', $kategori_terpilih);
} elseif ($filter_type == 'supplier' && !empty($supplier_terpilih)) {
    $sql_base = "SELECT kode, nama, supplier, satuan FROM barang WHERE CONVERT(supplier USING utf8) = ?"; $params = [$supplier_terpilih]; $types = "s"; $judul_file .= "_Sup_" . preg_replace('/[^A-Za-z0-9_\-]/', '_', $supplier_terpilih);
} else { die("Filter invalid."); }

$sql_base .= " ORDER BY nama ASC"; $stmt = $db->prepare($sql_base);
if (!$stmt) die("Prepare failed: " . $db->error);
$stmt->bind_param($types, ...$params); $stmt->execute(); $result_barang = $stmt->get_result();

if ($result_barang->num_rows > 0) {
    while ($barang = $result_barang->fetch_assoc()) {
        $metrics = getMetricsForPlanner( $barang['kode'], $db, $interval_hari_form );
        $d = (float)$metrics['d']; $stok_total = (int)$metrics['stok_total'];
        $kebutuhan_target = ceil($d * $prediksi_hari_form); $rekomendasi_pesan = max(0, $kebutuhan_target - $stok_total);
        $rekap_data[] = [ 'nama' => $barang['nama'], 'supplier' => $barang['supplier'], 'stok_total' => $stok_total, 'permintaan_harian' => round($d, 2), 'kebutuhan_target' => $kebutuhan_target, 'rekomendasi_pesan' => $rekomendasi_pesan, 'satuan' => $barang['satuan'] ?? '' ];
    }
}
$stmt->close();
if (empty($rekap_data)) { die("Tidak ada data rekap untuk diekspor."); }

// 4. Buat Spreadsheet
$spreadsheet = new Spreadsheet(); $sheet = $spreadsheet->getActiveSheet(); $sheet->setTitle('Rekap Kebutuhan');

// 5. Header Excel
$headers = ['Nama Barang', 'Supplier (Kode)', 'Stok Saat Ini', 'Permintaan Harian (d)', 'Kebutuhan ' . $prediksi_hari_form . ' Hari', 'Rekomendasi Pesan', 'Satuan']; $col = 'A';
foreach($headers as $h) { $sheet->setCellValue($col . '1', $h); $col++; }
$lastCol = chr(ord('A') + count($headers) - 1);
$sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray(['font' => ['bold' => true], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

// 6. Data Excel
$row = 2;
foreach ($rekap_data as $item) {
    $sheet->setCellValue('A' . $row, $item['nama']); $sheet->setCellValue('B' . $row, $item['supplier']); $sheet->setCellValue('C' . $row, $item['stok_total']);
    $sheet->setCellValue('D' . $row, $item['permintaan_harian']); $sheet->setCellValue('E' . $row, $item['kebutuhan_target']); $sheet->setCellValue('F' . $row, $item['rekomendasi_pesan']); $sheet->setCellValue('G' . $row, $item['satuan']);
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