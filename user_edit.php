<?php
// Header akan memuat config.php dan functions.php
require_once 'templates/_header.php';
require_login();
check_role('admin'); // Hanya admin

$user_id_to_edit = $_GET['id'] ?? 0;
if ($user_id_to_edit <= 0) { header('Location: user_management.php?error=ID invalid.'); exit; } // Path root

$stmt = $db->prepare("SELECT username, nama_lengkap, role FROM users WHERE id_user = ?");
$stmt->bind_param("i", $user_id_to_edit); $stmt->execute(); $result = $stmt->get_result(); $user = $result->fetch_assoc();
if (!$user) { header('Location: user_management.php?error=User tidak ada.'); exit; } // Path root
$stmt->close();
$page_title = "Ubah User: " . htmlspecialchars($user['username']); // Set title sebelum _header
?>

<?php /* Kode PHP untuk menampilkan pesan error/sukses dari _header.php */ ?>

<div class="widget-container-grid" style="grid-template-columns: 1fr;">
    <section class="widget-container">
        <h2><i class="fas fa-pen"></i> Form Ubah User: <?php echo htmlspecialchars($user['username']); ?></h2>
        <form action="user_process.php" method="POST" class="user-form"> <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="id_user" value="<?php echo $user_id_to_edit; ?>">
            <div class="input-group"><label for="username">Username</label><input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required></div>
            <div class="input-group"><label for="nama_lengkap">Nama Lengkap</label><input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>"></div>
            <div class="input-group"><label for="role">Role</label><select name="role" id="role" required><option value="karyawan" <?php echo ($user['role'] == 'karyawan') ? 'selected' : ''; ?>>Karyawan</option><option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option></select><?php if ($user_id_to_edit == 1): ?><small style="color:red; font-weight:bold;">Role Admin Utama (ID 1) tidak bisa diubah.</small><script>document.getElementById('role').disabled = true;</script><?php endif; ?></div>
            <hr class="parameter-divider">
            <div class="input-group"><label for="new_password">Password Baru (Opsional)</label><input type="password" id="new_password" name="new_password"><small>Kosongkan jika tidak ganti password.</small></div>
            <div class="form-actions"><button type="submit" class="btn-login"><i class="fas fa-save"></i> Simpan</button><a href="user_management.php" class="btn-action cancel">Batal</a></div> </form>
    </section>
</div>

<?php
require_once 'templates/_footer.php'; // Path footer
?>