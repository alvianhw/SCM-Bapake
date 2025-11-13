<?php
// Header akan memuat config.php dan functions.php
require_once 'templates/_header.php';
require_login();
check_role('admin'); // Hanya admin
?>

<?php /* Kode PHP untuk menampilkan pesan error/sukses dari _header.php */ ?>

<div class="widget-container-grid" style="grid-template-columns: 1fr;">
    <section class="widget-container">
        <h2><i class="fas fa-user-plus"></i> Form Tambah User Baru</h2>
        <form action="user_process.php" method="POST" class="user-form"> <input type="hidden" name="action" value="add_user">
            <div class="input-group"><label for="new_username">Username Baru</label><input type="text" id="new_username" name="new_username" required></div>
            <div class="input-group"><label for="new_user_password">Password Baru</label><input type="password" id="new_user_password" name="new_user_password" required></div>
            <div class="input-group"><label for="new_nama_lengkap">Nama Lengkap</label><input type="text" id="new_nama_lengkap" name="new_nama_lengkap"></div>
            <div class="input-group"><label for="role">Role</label><select name="role" id="role" required><option value="karyawan">Karyawan</option><option value="admin">Admin</option></select></div>
            <div class="form-actions"><button type="submit" class="btn-login"><i class="fas fa-plus"></i> Tambah</button><a href="user_management.php" class="btn-action cancel">Batal</a></div> </form>
    </section>
</div>

<?php
require_once 'templates/_footer.php'; // Path footer
?>