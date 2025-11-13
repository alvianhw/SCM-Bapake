<?php
require_once 'config.php';
require_once 'src/functions.php'; // Path ke functions
require_login();
check_role('admin'); // Hanya admin yang boleh hapus

$redirect_url = 'riwayat_opname.php'; // Halaman kembali default
$error_msg = '';
$success_msg = '';
$ids_to_delete = [];

// Cek apakah ini bulk delete (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_delete') {
    // --- Bulk Delete ---
    if (isset($_POST['log_ids']) && is_array($_POST['log_ids'])) {
        foreach ($_POST['log_ids'] as $log_id) {
            $id = filter_var($log_id, FILTER_VALIDATE_INT); // Validasi integer
            if ($id !== false && $id > 0) { // Pastikan hasil validasi benar
                $ids_to_delete[] = $id;
            }
        }
    }
    // Ambil parameter redirect dari form
    if (isset($_POST['redirect_params'])) {
        // Hindari parsing string kosong
        if (!empty(trim($_POST['redirect_params']))) {
             parse_str($_POST['redirect_params'], $redirect_params_array);
             if (!empty($redirect_params_array)) {
                 $redirect_url .= '?' . http_build_query($redirect_params_array);
             }
        }
    }

    if (empty($ids_to_delete)) {
        $error_msg = 'Tidak ada item log valid yang dipilih untuk dihapus.';
    }

// Cek apakah ini single delete (GET)
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    // --- Single Delete ---
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        $ids_to_delete[] = $id;
    } else {
        $error_msg = 'ID Log tidak valid.';
    }
    // Ambil parameter redirect dari URL GET
    $params_back = $_GET;
    unset($params_back['id']);
    $query_string_back = http_build_query($params_back);
    if (!empty($query_string_back)) {
        $redirect_url .= '?' . $query_string_back;
    }
} else {
    $error_msg = 'Aksi tidak valid atau ID tidak ditemukan.';
}

// Lanjutkan proses delete jika ada ID valid dan tidak ada error
if (empty($error_msg) && !empty($ids_to_delete)) {
    // Buat placeholder (?) sebanyak jumlah ID
    $placeholders = implode(',', array_fill(0, count($ids_to_delete), '?'));
    // Buat string tipe data ('i' sebanyak jumlah ID)
    $types = str_repeat('i', count($ids_to_delete));

    $sql_delete = "DELETE FROM log_opname WHERE id_log IN ($placeholders)";
    $stmt = $db->prepare($sql_delete);

    if (!$stmt) {
        $error_msg = 'Gagal prepare query delete: ' . $db->error;
    } else {
        // Bind parameter menggunakan spread operator (...)
        $stmt->bind_param($types, ...$ids_to_delete);

        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            if ($affected_rows > 0) {
                $success_msg = $affected_rows . ' data log opname berhasil dihapus.';
            } else {
                $error_msg = 'Tidak ada data log yang cocok ditemukan untuk dihapus.';
            }
        } else {
            $error_msg = 'Gagal menghapus data log: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Redirect kembali dengan pesan
$separator = (strpos($redirect_url, '?') === false) ? '?' : '&';
if (!empty($success_msg)) {
    header('Location: ' . $redirect_url . $separator . 'success=' . urlencode($success_msg));
} else {
    if (empty($error_msg)) $error_msg = 'Terjadi kesalahan tidak diketahui.';
    header('Location: ' . $redirect_url . $separator . 'error=' . urlencode($error_msg));
}

$db->close();
exit;
?>