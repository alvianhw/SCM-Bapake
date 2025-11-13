<?php
// 1. Sertakan file
require_once 'config.php';
require_once 'src/functions.php'; // Path functions
require_once 'vendor/autoload.php'; // Path vendor

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

require_login();
check_role('admin'); // Hanya admin

// 2. Ambil Parameter Filter
$filter_tanggal_mulai = $_GET['tgl_mulai'] ?? ''; $filter_tanggal_selesai = $_GET['tgl_selesai'] ?? ''; $filter_username = $_GET['username'] ?? ''; $filter_barang = $_GET['barang'] ?? ''; $filter_sesi = $_GET['sesi'] ?? ''; $filter_lokasi = $_GET['lokasi'] ?? ''; $filter_hanya_selisih = isset($_GET['hanya_selisih']) ? 1 : 0;
// [BARU] Filter Kategori & Sub
$filter_kategori = $_GET['kategori'] ?? '';
$filter_sub_kategori = $_GET['sub_kategori'] ?? '';

// 3. Bangun Query Utama
$sql_base = "SELECT lo.id_log, lo.tanggal_cek, lo.username_cek, lo.sesi_opname_id, lo.kode_barang, lo.nama_barang, lo.satuan, lo.lokasi_cek, lo.stok_db, lo.stok_lapangan, lo.selisih
             FROM log_opname lo
             LEFT JOIN barang b ON CONVERT(lo.kode_barang USING utf8) = CONVERT(b.kode USING utf8)"; // Join untuk filter kat/sub
$where_clauses = []; $params = []; $types = "";

// Tambahkan filter (sama seperti di riwayat_opname.php)
if (!empty($filter_tanggal_mulai)) { $where_clauses[] = "DATE(lo.tanggal_cek) >= ?"; $params[] = $filter_tanggal_mulai; $types .= "s"; }
if (!empty($filter_tanggal_selesai)) { $where_clauses[] = "DATE(lo.tanggal_cek) <= ?"; $params[] = $filter_tanggal_selesai; $types .= "s"; }
if (!empty($filter_username)) { $where_clauses[] = "CONVERT(lo.username_cek USING utf8) = ?"; $params[] = $filter_username; $types .= "s"; }
if (!empty($filter_barang)) { $where_clauses[] = "(CONVERT(lo.kode_barang USING utf8) LIKE ? OR CONVERT(lo.nama_barang USING utf8) LIKE ?)"; $like_barang = "%" . $filter_barang . "%"; $params[] = $like_barang; $params[] = $like_barang; $types .= "ss"; }
if (!empty($filter_sesi)) { $where_clauses[] = "CONVERT(lo.sesi_opname_id USING utf8) = ?"; $params[] = $filter_sesi; $types .= "s"; }
if (!empty($filter_lokasi)) { $where_clauses[] = "CONVERT(lo.lokasi_cek USING utf8) = ?"; $params[] = $filter_lokasi; $types .= "s"; }
if ($filter_hanya_selisih) { $where_clauses[] = "lo.selisih != 0"; }
if (!empty($filter_kategori)) { $where_clauses[] = "CONVERT(b.kategori USING utf8) = ?"; $params[] = $filter_kategori; $types .= "s"; }
if (!empty($filter_sub_kategori)) { $where_clauses[] = "CONVERT(b.golongan USING utf8) = ?"; $params[] = $filter_sub_kategori; $types .= "s"; }

if (!empty($where_clauses)) { $sql_base .= " WHERE " . implode(" AND ", $where_clauses); }
$sql_base .= " ORDER BY lo.tanggal_cek DESC";

// 4. Eksekusi Query
$riwayat_data = []; $stmt = $db->prepare($sql_base);
if (!$stmt) die("DB Error prepare: ".$db->error);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute(); $result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $riwayat_data[] = $row; }
$stmt->close(); $db->close();
if (empty($riwayat_data)) die("Tidak ada riwayat untuk diekspor.");

// 5. Buat Spreadsheet
$spreadsheet = new Spreadsheet(); $sheet = $spreadsheet->getActiveSheet(); $sheet->setTitle('Riwayat Stok Opname');

// 6. Header Excel
$headers = ['Waktu Cek', 'Petugas', 'Sesi ID', 'Kode Barang', 'Nama Barang', 'Satuan', 'Lokasi', 'Stok Sistem', 'Stok Lapangan', 'Selisih']; $col = 'A';
foreach ($headers as $header) { $sheet->setCellValue($col . '1', $header); $col++; }
$lastCol = chr(ord('A') + count($headers) - 1);
$sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray(['font' => ['bold' => true], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

// 7. Data Excel
$rowNum = 2;
foreach ($riwayat_data as $log) {
    $excelDateValue = Date::PHPToExcel(strtotime($log['tanggal_cek'])); $sheet->setCellValue('A' . $rowNum, $excelDateValue); $sheet->getStyle('A' . $rowNum)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_DATETIME);
    $sheet->setCellValue('B' . $rowNum, $log['username_cek']); $sheet->setCellValue('C' . $rowNum, $log['sesi_opname_id']); $sheet->setCellValue('D' . $rowNum, $log['kode_barang']);
    $sheet->setCellValue('E' . $rowNum, $log['nama_barang']); $sheet->setCellValue('F' . $rowNum, $log['satuan']); $sheet->setCellValue('G' . $rowNum, ucfirst($log['lokasi_cek']));
    $sheet->setCellValue('H' . $rowNum, $log['stok_db']); $sheet->setCellValue('I' . $rowNum, $log['stok_lapangan']); $sheet->setCellValue('J' . $rowNum, $log['selisih']);
    $rowNum++;
}

// 8. Auto-size
foreach (range('A', $lastCol) as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

// 9. Header HTTP
$filename = "Riwayat_Stok_Opname_" . date('Ymd_His') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment;filename="' . $filename . '"'); header('Cache-Control: max-age=0'); /* ... headers ... */ header('Cache-Control: max-age=1'); header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); header('Cache-Control: cache, must-revalidate'); header('Pragma: public');

// 10. Output Excel
$writer = new Xlsx($spreadsheet); $writer->save('php://output');
exit;
?>