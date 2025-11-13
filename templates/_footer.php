</main> <footer class="main-footer">
        <div class="footer-content container">
            <div class="footer-section about">
                <h3>Tentang Toko Bapake</h3>
                <p>Sistem Manajemen Inventaris ini dirancang untuk membantu Toko Bapake dalam mengoptimalkan pengelolaan stok, perhitungan EOQ, ROP, dan Safety Stock agar operasional lebih efisien.</p>
            </div>
            <?php if (!isset($is_login_page) || !$is_login_page): ?>
                <div class="footer-section links">
                    <h3>Link Cepat</h3>
                    <ul>
                        <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                        <li><a href="planner.php"><i class="fas fa-calendar-alt"></i> Perencana</a></li>
                        <li><a href="stok_opname.php"><i class="fas fa-clipboard-check"></i> Stok Opname</a></li>
                         <?php if (($_SESSION['role'] ?? 'karyawan') === 'admin'): ?>
                            <li><a href="riwayat_opname.php"><i class="fas fa-history"></i> Riwayat</a></li>
                            <li><a href="user_management.php"><i class="fas fa-users-cog"></i> User</a></li>
                         <?php endif; ?>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="footer-section contact">
                <h3>Kontak</h3>
                <p><i class="fas fa-map-marker-alt"></i> Seponti Jaya</p>
                <p><i class="fas fa-phone"></i> (08xx) xxxx xxxx</p>
                <p><i class="fas fa-envelope"></i> email@tokobapake.com</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Toko Bapake. Seluruh Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    </body>
</html>