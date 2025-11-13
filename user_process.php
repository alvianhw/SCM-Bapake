<?php
require_once 'config.php';
require_once 'src/functions.php'; // Path ke functions
require_login(); // Pastikan user sudah login untuk semua aksi

// --- Proses Hapus User (via GET) ---
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    if ($action == 'delete_user') {
        check_role('admin'); // Hanya admin
        $id_to_delete = $_GET['id'] ?? 0;
        if ($id_to_delete == $_SESSION['user_id']) { header('Location: user_management.php?error=' . urlencode('Tidak bisa hapus diri sendiri.')); exit; }
        if ($id_to_delete == 1) { header('Location: user_management.php?error=' . urlencode('Admin utama tidak boleh dihapus.')); exit; }
        $stmt = $db->prepare("DELETE FROM users WHERE id_user = ?");
        $stmt->bind_param("i", $id_to_delete);
        if ($stmt->execute()) { header('Location: user_management.php?success=' . urlencode('User dihapus.')); }
        else { header('Location: user_management.php?error=' . urlencode('Gagal hapus: ' . $db->error)); }
        $stmt->close(); exit;
    }
}

// --- Proses Tambah, Ubah, Ganti Password (via POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- Ganti Password Saya ---
    if ($action == 'change_pass') {
        // Tidak perlu check_role()
        $old_pass = $_POST['old_password']; $new_pass = $_POST['new_password']; $confirm_pass = $_POST['confirm_new_password']; $user_id = $_SESSION['user_id'];
        if (empty($old_pass) || empty($new_pass) || empty($confirm_pass)) { header('Location: user_management.php?error=' . urlencode('Semua field wajib diisi.')); exit; }
        if ($new_pass !== $confirm_pass) { header('Location: user_management.php?error=' . urlencode('Password baru tidak cocok.')); exit; }
        $result = gantiPassword($user_id, $old_pass, $new_pass, $db);
        if ($result === true) { header('Location: user_management.php?success=' . urlencode('Password berhasil diganti.')); }
        else { header('Location: user_management.php?error=' . urlencode($result)); }
        exit;
    }

    // --- Tambah User Baru ---
    if ($action == 'add_user') {
        check_role('admin'); // Hanya admin
        $new_username = $_POST['new_username']; $new_password = $_POST['new_user_password']; $new_nama = $_POST['new_nama_lengkap'] ?? ''; $role = $_POST['role'] ?? 'karyawan';
        if (!in_array($role, ['admin', 'karyawan'])) { $role = 'karyawan'; }
        if (empty($new_username) || empty($new_password)) { header('Location: user_tambah.php?error=' . urlencode('Username & Password wajib.')); exit; }
        $result = tambahUser($new_username, $new_password, $new_nama, $role, $db);
        if ($result === true) { header('Location: user_management.php?success=' . urlencode('User ' . $new_username . ' ditambah.')); }
        else { header('Location: user_tambah.php?error=' . urlencode($result)); }
        exit;
    }

    // --- Update User ---
    if ($action == 'update_user') {
        check_role('admin'); // Hanya admin
        $id_to_update = $_POST['id_user'] ?? 0; $username = $_POST['username']; $nama_lengkap = $_POST['nama_lengkap'] ?? ''; $new_password = $_POST['new_password']; $role = $_POST['role'] ?? 'karyawan';
        if (!in_array($role, ['admin', 'karyawan'])) { $role = 'karyawan'; }
        if ($id_to_update == 1) { $role = 'admin'; } // Amankan admin utama
        if (empty($username) || $id_to_update <= 0) { header('Location: user_edit.php?id=' . $id_to_update . '&error=' . urlencode('Username wajib.')); exit; }

        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET username = ?, nama_lengkap = ?, password_hash = ?, role = ? WHERE id_user = ?");
            $stmt->bind_param("ssssi", $username, $nama_lengkap, $hashed_password, $role, $id_to_update);
        } else {
            $stmt = $db->prepare("UPDATE users SET username = ?, nama_lengkap = ?, role = ? WHERE id_user = ?");
            $stmt->bind_param("sssi", $username, $nama_lengkap, $role, $id_to_update);
        }

        if ($stmt->execute()) {
            if ($id_to_update == $_SESSION['user_id']) { $_SESSION['role'] = $role; }
             header('Location: user_management.php?success=' . urlencode('User ' . $username . ' diperbarui.'));
        } else {
            $error_msg = $db->error; if ($db->errno == 1062) { $error_msg = "Username '$username' sudah ada."; }
            header('Location: user_edit.php?id=' . $id_to_update . '&error=' . urlencode('Gagal update: ' . $error_msg));
        }
        $stmt->close(); exit;
    }
}

// Redirect default
header('Location: user_management.php');
exit;
?>