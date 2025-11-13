<?php
// Fungsi start_session ada di functions.php, tapi kita panggil manual di sini
// karena halaman login tidak pakai _header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, lempar ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
$page_title = "Login"; // Judul untuk tab browser
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Toko Bapake</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="login-page-body">

    <div class="login-container-wrapper">
        <div class="login-box">
            <div class="login-logo-area">
                 <img src="img/logo.png" alt="Logo Toko Bapake" class="login-logo">
                <h1>Toko Bapake</h1>
                <span>Sistem Manajemen Inventaris</span>
            </div>

            <form action="login_process.php" method="POST">

                <?php
                // Tampilkan pesan error/sukses dari proses login/logout
                if (isset($_GET['error'])) {
                    echo '<p class="message error">' . htmlspecialchars(urldecode($_GET['error'])) . '</p>';
                }
                if (isset($_GET['success'])) {
                    echo '<p class="message success">' . htmlspecialchars(urldecode($_GET['success'])) . '</p>';
                }
                ?>

                <div class="input-group">
                    <label for="username"><i class="fas fa-user"></i> Username</label>
                    <input type="text" id="username" name="username" required placeholder="Masukkan username">
                </div>
                <div class="input-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" required placeholder="Masukkan password">
                </div>
                <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> Login</button>
            </form>
        </div>
    </div>

<?php
// Set variabel penanda bahwa ini halaman login
$is_login_page = true;

// Panggil footer (sesuaikan path)
require_once 'templates/_footer.php'; // [PATH BARU]
?>