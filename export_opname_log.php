<?php
require_once 'config.php';
require_once 'src/functions.php'; // Path ke functions
require_login();
check_role('admin'); // Hanya admin yang boleh hapus

$redirect_url = 'riwayat_opname.php'; // Halaman kembali default
$error_msg = '';
$success_msg = '';
$ids_to_delete = [];

// Cek apakah ini bulk delete (POST) atau single delete (GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_delete') {
    // --- Bulk Delete ---
    if (isset($_POST['log_ids']) && is_array($_POST['log_ids'])) {
        // Sanitasi ID
        foreach ($_POST['log_ids'] as $log_id) {
            $id = filter_var($log_id, FILTER_VALIDATE_INT);
            if ($id > 0) {
                $ids_to_delete[] = $id;
            }
        }
    }
    // Ambil parameter redirect dari form
    if (isset($_POST['redirect_params'])) {
        parse_str($_POST['redirect_params'], $redirect_params_array);
        if (!empty($redirect_params_array)) {
            $redirect_url .= '?' . http_build_query($redirect_params_array);
        }
    }

    if (empty($ids_to_delete)) {
        $error_msg = 'Tidak ada item valid yang dipilih untuk dihapus.';
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    // --- Single Delete ---
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id > 0) {
        $ids_to_delete[] = $id;
    } else {
        $error_msg = 'ID Log tidak valid.';
    }
    // Ambil parameter redirect dari URL GET
    $params_back = $_GET;
    unset($params_back['id']); // Hapus id log dari parameter kembali
    $query_string_back = http_build_query($params_back);
    if (!empty($query_string_back)) {
        $redirect_url .= '?' . $query_string_back;
    }
} else {
    $error_msg = 'Aksi tidak valid atau ID tidak ditemukan.';
}

// Lanjutkan proses delete jika ada ID valid dan tidak ada error sebelumnya
if (empty($error_msg) && !empty($ids_to_delete)) {
    // Buat placeholder (?) sebanyak jumlah ID
    $placeholders = implode(',', array_fill(0, count($ids_to_delete), '?'));
    // Buat string tipe data (semua integer 'i')
    $types = str_repeat('i', count($ids_to_delete));

    // Siapkan query delete dengan IN clause
    $sql_delete = "DELETE FROM log_opname WHERE id_log IN ($placeholders)";
    $stmt = $db->prepare($sql_delete);

    if (!$stmt) {
        $error_msg = 'Gagal prepare query delete: ' . $db->error;
    } else {
        // Bind parameter
        $stmt->bind_param($types, ...$ids_to_delete);

        // Eksekusi delete
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            if ($affected_rows > 0) {
                $success_msg = $affected_rows . ' data log opname berhasil dihapus.';
            } else {
                // Mungkin ID tidak ditemukan (sudah dihapus sebelumnya?)
                $error_msg = 'Tidak ada data log yang dihapus (mungkin sudah dihapus sebelumnya).';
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
    // Jika tidak ada error msg spesifik, buat default
    if (empty($error_msg)) $error_msg = 'Terjadi kesalahan tidak diketahui.';
    header('Location: ' . $redirect_url . $separator . 'error=' . urlencode($error_msg));
}

$db->close();
exit;
?>