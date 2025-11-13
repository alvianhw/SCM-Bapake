<?php
// 1. Sertakan file
require_once 'config.php';
require_once 'src/functions.php'; // Path functions
require_once 'vendor/autoload.php'; // Path vendor

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

require_login();
check_role('admin'); // Hanya admin

// 2. Ambil data user
$sql_users = "SELECT id_user, username, nama_lengkap, role FROM users ORDER BY id_user ASC";
$result_users = $db->query($sql_users);

// 3. Buat Spreadsheet
$spreadsheet = new Spreadsheet(); $sheet = $spreadsheet->getActiveSheet(); $sheet->setTitle('Daftar Pengguna');

// 4. Header Excel
$headers = ['ID User', 'Username', 'Nama Lengkap', 'Role']; $col = 'A';
foreach($headers as $h) { $sheet->setCellValue($col . '1', $h); $col++; }
$lastCol = chr(ord('A') + count($headers) - 1);
$sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray(['font' => ['bold' => true], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);

// 5. Data Excel
$row = 2;
if ($result_users && $result_users->num_rows > 0) {
    while ($user = $result_users->fetch_assoc()) {
        $sheet->setCellValue('A' . $row, $user['id_user']); $sheet->setCellValue('B' . $row, $user['username']);
        $sheet->setCellValue('C' . $row, $user['nama_lengkap']); $sheet->setCellValue('D' . $row, ucfirst($user['role']));
        $row++;
    }
}
$db->close(); // Tutup koneksi

// 6. Auto-size
foreach (range('A', $lastCol) as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

// 7. Header HTTP
$filename = "Daftar_Pengguna_" . date('Ymd_His') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment;filename="' . $filename . '"'); header('Cache-Control: max-age=0'); /* ... headers ... */ header('Cache-Control: max-age=1'); header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); header('Cache-Control: cache, must-revalidate'); header('Pragma: public');

// 8. Output Excel
$writer = new Xlsx($spreadsheet); $writer->save('php://output');
exit;
?>