<?php
// Header akan memuat config.php dan functions.php
require_once 'templates/_header.php';
require_login();
check_role('admin'); // Hanya admin

// Ambil data user
$sql_users = "SELECT id_user, username, nama_lengkap, role FROM users ORDER BY username ASC";
$result_users = $db->query($sql_users);
?>

<?php /* Kode PHP untuk menampilkan pesan error/sukses dari _header.php */ ?>

<div class="action-bar">
    <a href="user_tambah.php" class="btn-filter"><i class="fas fa-plus"></i> Tambah User Baru</a>
    <a href="export_users.php" class="btn-action export" target="_blank"><i class="fas fa-file-excel"></i> Ekspor Daftar User</a> </div>

<div class="widget-container-grid">
    <section class="widget-container" id="user-list-widget">
        <h2><i class="fas fa-users"></i> Daftar Pengguna Sistem</h2>
        <div class="table-responsive">
            <table class="table-dashboard">
                <thead><tr><th>ID</th><th>Username</th><th>Nama</th><th>Role</th><th style="width: 150px;">Aksi</th></tr></thead>
                <tbody>
                    <?php if ($result_users && $result_users->num_rows > 0): ?>
                        <?php mysqli_data_seek($result_users, 0); while ($user = $result_users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $user['id_user']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                                <td class="actions-cell">
                                    <a href="user_edit.php?id=<?php echo $user['id_user']; ?>" class="btn-action edit"><i class="fas fa-pen"></i> Ubah</a> <?php if ($user['id_user'] != $_SESSION['user_id'] && $user['id_user'] != 1): ?>
                                        <a href="user_process.php?action=delete_user&id=<?php echo $user['id_user']; ?>" class="btn-action delete" onclick="return confirm('Yakin hapus <?php echo htmlspecialchars($user['username']); ?>?');"><i class="fas fa-trash"></i> Hapus</a> <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">Belum ada pengguna.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="widget-container" id="change-pass-widget">
         <h2><i class="fas fa-key"></i> Ganti Password Saya</h2>
        <p>Ganti password Anda sendiri.</p>
        <form action="user_process.php" method="POST" class="user-form"> <input type="hidden" name="action" value="change_pass">
            <div class="input-group"><label for="old_password">Password Lama</label><input type="password" id="old_password" name="old_password" required></div>
            <div class="input-group"><label for="new_password">Password Baru</label><input type="password" id="new_password" name="new_password" required></div>
            <div class="input-group"><label for="confirm_new_password">Konfirmasi</label><input type="password" id="confirm_new_password" name="confirm_new_password" required></div>
            <button type="submit" class="btn-login"><i class="fas fa-save"></i> Ganti Password</button>
        </form>
    </section>
</div>

<?php
require_once 'templates/_footer.php'; // Path footer
?>